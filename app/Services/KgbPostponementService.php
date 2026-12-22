<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\KgbPostponement;
use App\Models\KgbRecord;
use App\Models\KgbStatusHistory;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class KgbPostponementService
{
    /** Status di mana jadwal hasil penundaan masih boleh digeser oleh keputusan baru. */
    private const EARLY = [
        KgbStatus::Upcoming, KgbStatus::PerluPersiapan, KgbStatus::MenungguDokumen, KgbStatus::SiapDiproses,
    ];

    public function __construct(
        private CareerTimelineService $timeline,
        private EmployeeDocumentService $documents,
    ) {}

    /** Null bila KGB boleh ditunda; selain itu alasan penolakan. */
    public function blockReason(KgbRecord $record): ?string
    {
        if ($record->status === KgbStatus::Selesai) {
            return 'KGB ini sudah selesai dan tidak bisa ditunda.';
        }
        if ($record->status === KgbStatus::Dibatalkan) {
            return 'KGB ini sudah dibatalkan.';
        }
        if ($record->status === KgbStatus::Ditunda) {
            $resulting = $record->postponements()->orderByDesc('id')->first()?->resultingRecord;

            if (! $resulting) {
                return 'Penundaan sebelumnya tidak punya jadwal hasil. Periksa data.';
            }
            if (! in_array($resulting->status, self::EARLY, true) || $resulting->sk_number) {
                return 'Jadwal hasil penundaan sudah diproses. Tunda jadwal barunya, bukan jadwal ini.';
            }
        }

        return null;
    }

    /** @param array<string, mixed> $data postponed_tmt, decision_date, decision_number, reason, notes */
    public function postpone(KgbRecord $record, array $data, ?UploadedFile $file = null): KgbPostponement
    {
        if ($reason = $this->blockReason($record)) {
            throw ValidationException::withMessages(['record' => $reason]);
        }

        $original = CarbonImmutable::instance($record->planned_tmt)->startOfDay();
        $postponed = CarbonImmutable::parse($data['postponed_tmt'])->startOfDay();

        if (! $postponed->gt($original)) {
            throw ValidationException::withMessages([
                'postponed_tmt' => 'TMT hasil penundaan harus setelah jadwal KGB awal.',
            ]);
        }

        $document = null;

        try {
            return DB::transaction(function () use ($record, $data, $file, $original, $postponed, &$document) {
                $employee = $record->employee;

                if ($file) {
                    $document = $this->documents->store($employee, [
                        'category' => 'penundaan',
                        'title' => 'Penundaan KGB '.$original->format('d-m-Y'),
                        'document_number' => $data['decision_number'] ?? null,
                        'document_date' => $data['decision_date'],
                    ], $file);
                }

                $revising = $record->status === KgbStatus::Ditunda;
                $resulting = $revising
                    ? $record->postponements()->orderByDesc('id')->first()->resultingRecord
                    : null;

                $postponement = $record->postponements()->create([
                    'employee_id' => $employee->id,
                    'original_tmt' => $original->toDateString(),
                    'postponed_tmt' => $postponed->toDateString(),
                    'duration_months' => (int) round($original->diffInMonths($postponed)),
                    'reason' => $data['reason'] ?? null,
                    'decision_number' => $data['decision_number'] ?? null,
                    'decision_date' => $data['decision_date'],
                    'document_id' => $document?->id,
                    'notes' => $data['notes'] ?? null,
                ]);

                if ($revising) {
                    $resulting->update(['planned_tmt' => $postponed->toDateString()]);
                    $this->log($resulting, $resulting->status, $resulting->status,
                        'TMT jadwal diubah menjadi '.$postponed->format('d-m-Y').' mengikuti keputusan penundaan baru.');
                } else {
                    $resulting = KgbRecord::create([
                        'employee_id' => $employee->id,
                        'previous_record_id' => $record->id,
                        'basis_type' => 'penundaan',
                        'cycle_years' => $record->cycle_years,
                        'planned_tmt' => $postponed->toDateString(),
                        'status' => KgbStatus::Upcoming->value,
                    ]);
                    $this->log($resulting, null, KgbStatus::Upcoming, 'Jadwal hasil penundaan.');

                    $from = $record->status;
                    $record->update(['status' => KgbStatus::Ditunda->value]);
                    $this->log($record, $from, KgbStatus::Ditunda,
                        'Ditunda hingga '.$postponed->format('d-m-Y').'.');
                }

                $postponement->update(['resulting_record_id' => $resulting->id]);

                $this->timeline->recordSource('kgb_postponement_id', $postponement->id, $employee->id, [
                    'category' => 'kgb_penundaan',
                    'event_date' => $postponement->decision_date->toDateString(),
                    'title' => 'Penundaan KGB hingga '.$postponed->format('d-m-Y'),
                    'detail' => [
                        'Jadwal KGB awal' => $original->format('d-m-Y'),
                        'TMT hasil penundaan' => $postponed->format('d-m-Y'),
                        'Durasi penundaan' => $postponement->duration_months.' bulan',
                        'Tanggal keputusan' => $postponement->decision_date->format('d-m-Y'),
                        'Nomor keputusan' => $postponement->decision_number ?? '-',
                        'Alasan' => $postponement->reason ?? '-',
                    ],
                ]);

                return $postponement->fresh();
            });
        } catch (\Throwable $e) {
            if ($document) {
                Storage::disk('local')->delete($document->stored_path);
            }
            throw $e;
        }
    }

    private function log(KgbRecord $record, ?KgbStatus $from, KgbStatus $to, string $note): void
    {
        KgbStatusHistory::create([
            'kgb_record_id' => $record->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_at' => now(),
        ]);
    }
}
