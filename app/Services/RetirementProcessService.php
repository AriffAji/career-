<?php

namespace App\Services;

use App\Enums\PromotionStatus;
use App\Models\Employee;
use App\Models\RetirementRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RetirementProcessService
{
    public function __construct(
        private EmployeeDocumentService $documents,
        private CareerTimelineService $timeline,
    ) {}

    public function start(Employee $employee): void
    {
        $busy = RetirementRecord::where('employee_id', $employee->id)
            ->where('status', '!=', PromotionStatus::Dibatalkan->value)->exists();
        if ($busy) {
            $this->fail('status', 'Pengurusan pensiun sudah ada.');
        }

        // Daftar persyaratan disalin dari pengurusan sebelumnya, tanpa centang.
        $previous = RetirementRecord::latest('id')->first()?->checklist ?? [];

        RetirementRecord::create([
            'employee_id' => $employee->id,
            'status' => PromotionStatus::Direncanakan,
            'checklist' => array_map(fn ($i) => ['name' => $i['name'], 'done_at' => null], $previous),
            'status_log' => [$this->log(PromotionStatus::Direncanakan)],
        ]);
    }

    public function update(RetirementRecord $r, array $data): void
    {
        $this->assertOpen($r);
        $r->update($data);
    }

    public function changeStatus(RetirementRecord $r, PromotionStatus $to): void
    {
        $this->assertOpen($r);
        if ($to === PromotionStatus::Selesai || $to === $r->status) {
            $this->fail('status', 'Pilih status lain. Selesai hanya lewat unggah SK.');
        }
        $r->update(['status' => $to, 'status_log' => [...$r->status_log, $this->log($to)]]);
    }

    public function checklist(RetirementRecord $r, array $done, ?string $newItem): void
    {
        $this->assertOpen($r);
        $items = $r->checklist;
        foreach ($items as $i => $item) {
            $items[$i]['done_at'] = in_array($i, $done) ? ($item['done_at'] ?? now()->toDateString()) : null;
        }
        if (filled($newItem)) {
            $items[] = ['name' => $newItem, 'done_at' => null];
        }
        $r->update(['checklist' => $items]);
    }

    public function finalize(RetirementRecord $record, UploadedFile $file): void
    {
        $path = null;

        try {
            DB::transaction(function () use ($record, $file, &$path) {
                $r = RetirementRecord::lockForUpdate()->findOrFail($record->id);
                $this->assertOpen($r);
                if (! $r->effective_tmt || ! $r->sk_number || ! $r->sk_date) {
                    $this->fail('file', 'Simpan dulu TMT pensiun, nomor SK, dan tanggal SK.');
                }

                $document = $this->documents->store($r->employee, [
                    'category' => 'sk_pensiun',
                    'title' => 'SK pensiun',
                    'document_number' => $r->sk_number,
                    'document_date' => $r->sk_date->toDateString(),
                ], $file);
                $path = $document->stored_path;

                $r->update([
                    'status' => PromotionStatus::Selesai,
                    'status_log' => [...$r->status_log, $this->log(PromotionStatus::Selesai)],
                    'sk_document_id' => $document->id,
                ]);

                $this->timeline->recordSource('retirement_record_id', $r->id, $r->employee_id, [
                    'category' => 'pensiun',
                    'event_date' => $r->effective_tmt->toDateString(),
                    'title' => 'Pensiun',
                    'description' => 'SK '.$r->sk_number,
                ]);

                $this->apply($r);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    /** Status pegawai diubah sekali, setelah TMT tiba. */
    public function apply(RetirementRecord $r): void
    {
        if ($r->applied_at || $r->effective_tmt->isFuture()) {
            return;
        }
        $r->employee->forceFill(['employment_status' => 'pensiun', 'retirement_date' => $r->effective_tmt])->save();
        $r->update(['applied_at' => now()]);
    }

    private function assertOpen(RetirementRecord $r): void
    {
        if (! $r->status->isOpen()) {
            $this->fail('status', 'Pengurusan sudah ditutup.');
        }
    }

    private function log(PromotionStatus $status): array
    {
        return ['status' => $status->value, 'at' => now()->format('d-m-Y H:i')];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
