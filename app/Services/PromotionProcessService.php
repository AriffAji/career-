<?php

namespace App\Services;

use App\Enums\PromotionStatus;
use App\Models\PromotionRecord;
use App\Models\SalaryTableRow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionProcessService
{
    public function __construct(private PromotionMonitoringService $monitoring) {}

    public function update(PromotionRecord $record, array $data): void
    {
        $this->assertOpen($record);
        $last = $this->monitoring->facts($record->employee)['last_tmt'];

        foreach (['planned_tmt', 'effective_tmt'] as $field) {
            if ($last && filled($data[$field] ?? null) && $last->toDateString() >= $data[$field]) {
                throw ValidationException::withMessages([$field => 'TMT harus setelah TMT pangkat terakhir ('.$last->format('d-m-Y').').']);
            }
        }

        if (filled($data['new_grade'] ?? null)) {
            $data['new_grade'] = SalaryTableRow::normalizeGrade($data['new_grade']);
        }

        $record->update($data);
    }

    /** Status Selesai hanya lewat penyelesaian dengan SK (Hari 25b). */
    public function changeStatus(PromotionRecord $record, PromotionStatus $to, ?string $note = null): void
    {
        $this->assertOpen($record);

        if ($to === PromotionStatus::Selesai) {
            throw ValidationException::withMessages(['status' => 'Status Selesai hanya bisa setelah SK diunggah.']);
        }
        if ($to === $record->status) {
            throw ValidationException::withMessages(['status' => 'Status tidak berubah.']);
        }

        DB::transaction(function () use ($record, $to, $note) {
            $from = $record->status->value;
            $record->update(['status' => $to]);
            $record->statusHistories()->create(['from_status' => $from, 'to_status' => $to->value, 'note' => $note]);
        });
    }

    /** @param list<int|string> $doneIds */
    public function saveChecklist(PromotionRecord $record, array $doneIds): void
    {
        $this->assertOpen($record);
        $doneIds = array_map('intval', $doneIds);

        DB::transaction(function () use ($record, $doneIds) {
            foreach ($record->requirements()->get() as $item) {
                $done = in_array($item->id, $doneIds, true);
                if ($done !== $item->is_done) {
                    $item->update(['is_done' => $done, 'done_at' => $done ? now()->toDateString() : null]);
                }
            }
        });
    }

    public function assertOpen(PromotionRecord $record): void
    {
        if (! $record->status->isOpen()) {
            throw ValidationException::withMessages(['status' => 'Rencana sudah ditutup dan tidak dapat diubah.']);
        }
    }
}
