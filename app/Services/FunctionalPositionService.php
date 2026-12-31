<?php

namespace App\Services;

use App\Enums\PromotionStatus;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\FunctionalPositionRecord;
use App\Models\PositionRequirement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FunctionalPositionService
{
    public function __construct(private EmployeeDocumentService $documents) {}

    public function create(Employee $employee, array $data): FunctionalPositionRecord
    {
        $open = FunctionalPositionRecord::where('employee_id', $employee->id)
            ->whereIn('status', PromotionStatus::openValues())->exists();
        if ($open) {
            $this->fail('new_position_name', 'Masih ada pengurusan jabatan yang berjalan.');
        }

        return FunctionalPositionRecord::create($data + [
            'employee_id' => $employee->id,
            'old_position_name' => $employee->position_name,
            'old_position_level' => $employee->position_level,
            'status' => PromotionStatus::Direncanakan,
            'checklist' => PositionRequirement::where('is_active', true)->orderBy('id')->pluck('name')
                ->map(fn ($name) => ['name' => $name, 'done_at' => null])->all(),
            'status_log' => [$this->log(PromotionStatus::Direncanakan)],
        ]);
    }

    public function update(FunctionalPositionRecord $record, array $data): void
    {
        $this->assertOpen($record);
        $record->update($data);
    }

    public function changeStatus(FunctionalPositionRecord $record, PromotionStatus $to): void
    {
        $this->assertOpen($record);
        if ($to === PromotionStatus::Selesai || $to === $record->status) {
            $this->fail('status', 'Pilih status lain. Selesai hanya lewat unggah SK.');
        }
        $record->update(['status' => $to, 'status_log' => [...$record->status_log, $this->log($to)]]);
    }

    public function saveChecklist(FunctionalPositionRecord $record, array $done): void
    {
        $this->assertOpen($record);
        $items = $record->checklist;
        foreach ($items as $i => $item) {
            $items[$i]['done_at'] = in_array($i, $done) ? ($item['done_at'] ?? now()->toDateString()) : null;
        }
        $record->update(['checklist' => $items]);
    }

    public function finalize(FunctionalPositionRecord $record, UploadedFile $file): void
    {
        $path = null;

        try {
            DB::transaction(function () use ($record, $file, &$path) {
                $record = FunctionalPositionRecord::lockForUpdate()->findOrFail($record->id);
                $this->assertOpen($record);

                if (! $record->effective_tmt || ! $record->sk_number || ! $record->sk_date) {
                    $this->fail('file', 'Simpan dulu TMT, nomor SK, dan tanggal SK.');
                }

                $employee = $record->employee;
                $last = $employee->positionHistories()->reorder()->orderByDesc('effective_tmt')->first();
                if ($last && $record->effective_tmt->lte($last->effective_tmt)) {
                    $this->fail('file', 'TMT harus setelah TMT jabatan terakhir.');
                }

                $document = $this->documents->store($employee, [
                    'category' => 'sk_jabatan',
                    'title' => 'SK jabatan '.$record->new_position_name,
                    'document_number' => $record->sk_number,
                    'document_date' => $record->sk_date->toDateString(),
                ], $file);
                $path = $document->stored_path;

                $history = $employee->positionHistories()->forceCreate([
                    'position_name' => $record->new_position_name,
                    'position_level' => $record->new_position_level,
                    'effective_tmt' => $record->effective_tmt,
                    'origin' => 'kenaikan_jabatan',
                ]);
                EmployeeCareerEvent::where('position_history_id', $history->id)
                    ->update(['functional_position_record_id' => $record->id]);

                $record->update([
                    'status' => PromotionStatus::Selesai,
                    'status_log' => [...$record->status_log, $this->log(PromotionStatus::Selesai)],
                    'sk_document_id' => $document->id,
                    'position_history_id' => $history->id,
                ]);
                $this->apply($record);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    /** Profil diubah sekali saja, setelah TMT tiba. */
    public function apply(FunctionalPositionRecord $record): void
    {
        if ($record->applied_at || $record->effective_tmt->isFuture()) {
            return;
        }
        $record->employee->forceFill([
            'position_name' => $record->new_position_name,
            'position_level' => $record->new_position_level,
        ])->save();
        $record->update(['applied_at' => now()]);
    }

    private function assertOpen(FunctionalPositionRecord $record): void
    {
        if (! $record->status->isOpen()) {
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
