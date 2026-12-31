<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Enums\PromotionStatus;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\PromotionRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PromotionFinalizeService
{
    public function __construct(
        private PromotionProcessService $process,
        private PromotionMonitoringService $monitoring,
        private EmployeeDocumentService $documents,
        private KgbRankResolver $ranks,
    ) {}

    /** @return list<string> tanggal KGB yang perlu diperiksa ulang */
    public function finalize(PromotionRecord $record, UploadedFile $file): array
    {
        $path = null;

        try {
            return DB::transaction(function () use ($record, $file, &$path) {
                $record = PromotionRecord::lockForUpdate()->findOrFail($record->id);
                $this->process->assertOpen($record);

                foreach (['effective_tmt', 'sk_number', 'sk_date', 'new_grade', 'new_rank_name'] as $field) {
                    if (blank($record->$field)) {
                        throw ValidationException::withMessages(['file' => 'Lengkapi dan simpan dulu: TMT, nomor SK, tanggal SK, pangkat baru, dan golongan ruang baru.']);
                    }
                }

                $employee = $record->employee;
                $last = $this->monitoring->facts($employee)['last_tmt'];
                if ($last && $record->effective_tmt->lte($last)) {
                    throw ValidationException::withMessages(['file' => 'TMT pangkat baru harus setelah TMT pangkat terakhir.']);
                }

                // Pangkat lama yang hanya ada di data induk disimpan dulu sebagai riwayat.
                if (! $employee->rankHistories()->exists() && $employee->grade && $employee->rank_tmt) {
                    $employee->rankHistories()->create([
                        'rank_name' => $employee->rank_name, 'grade' => $employee->grade,
                        'effective_tmt' => $employee->rank_tmt, 'origin' => 'awal',
                    ]);
                }

                $document = $this->documents->store($employee, [
                    'category' => 'sk_pangkat',
                    'title' => 'SK kenaikan pangkat '.$record->new_grade,
                    'document_number' => $record->sk_number,
                    'document_date' => $record->sk_date->toDateString(),
                ], $file);
                $path = $document->stored_path;

                $from = $record->status->value;
                $record->update(['status' => PromotionStatus::Selesai, 'sk_document_id' => $document->id]);
                $record->statusHistories()->create(['from_status' => $from, 'to_status' => PromotionStatus::Selesai->value]);

                // Timeline terbentuk otomatis dari riwayat ini.
                $employee->rankHistories()->create([
                    'rank_name' => $record->new_rank_name, 'grade' => $record->new_grade,
                    'effective_tmt' => $record->effective_tmt, 'origin' => 'kenaikan_pangkat',
                    'promotion_record_id' => $record->id,
                ]);

                $this->applyCurrentRank($employee);

                return $this->refreshKgb($employee, $record);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    /** Data induk baru diubah bila TMT pangkat baru sudah tiba. */
    public function applyCurrentRank(Employee $employee): void
    {
        $latest = $employee->rankHistories()
            ->whereDate('effective_tmt', '<=', now()->toDateString())
            ->reorder()->orderByDesc('effective_tmt')->orderByDesc('id')->first();

        if (! $latest?->promotion_record_id || ($employee->rank_tmt && $employee->rank_tmt->gte($latest->effective_tmt))) {
            return;
        }

        $employee->forceFill([
            'rank_name' => $latest->rank_name, 'grade' => $latest->grade, 'rank_tmt' => $latest->effective_tmt,
        ])->save();
    }

    private function refreshKgb(Employee $employee, PromotionRecord $record): array
    {
        $affected = [];
        $items = KgbRecord::where('employee_id', $employee->id)
            ->whereNotIn('status', [KgbStatus::Selesai->value, KgbStatus::Dibatalkan->value])
            ->get();

        foreach ($items as $kgb) {
            $date = $kgb->effective_tmt ?? $kgb->planned_tmt;
            if ($date->gte($record->effective_tmt)) {
                $this->ranks->applySnapshot($kgb);
                $affected[] = $date->format('d-m-Y');
            }
        }

        return $affected;
    }
}
