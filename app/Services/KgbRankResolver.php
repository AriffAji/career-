<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\KgbRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class KgbRankResolver
{
    public function windowYears(): int
    {
        $default = (int) config('career.kgb_rank_window_years', 2);
        $value = (int) ApplicationSetting::getValue('kgb.rank_window_years', $default);

        return ($value >= 1 && $value <= 10) ? $value : $default;
    }

    public function resolve(Employee $employee, CarbonInterface $effectiveDate): KgbRankResolution
    {
        $asOf = CarbonImmutable::instance($effectiveDate)->startOfDay();
        $years = $this->windowYears();
        $start = $asOf->subYearsNoOverflow($years);
        $asOfStr = $asOf->toDateString();
        $startStr = $start->toDateString();

        $histories = EmployeeRankHistory::query()
            ->where('employee_id', $employee->id)
            ->orderBy('effective_tmt')
            ->orderBy('id')
            ->get();

        if ($histories->isEmpty()) {
            return $this->verify($asOf, $start, $years,
                'Belum ada riwayat pangkat. Pangkat pada tanggal efektif tidak bisa ditentukan.');
        }

        $baseline = $histories->first();
        $inForce = $histories->filter(fn ($h) => $h->effective_tmt->toDateString() <= $asOfStr)->last();

        if (! $inForce) {
            return $this->verify($asOf, $start, $years,
                'Riwayat pangkat paling awal (TMT '.$baseline->effective_tmt->format('d-m-Y')
                .') lebih baru dari tanggal efektif '.$asOf->format('d-m-Y').'. Pangkat pada tanggal itu belum tercatat.');
        }

        // Riwayat paling awal adalah data awal, bukan perubahan pangkat.
        $changes = $histories->filter(fn ($h) => $h->id !== $baseline->id
            && $h->effective_tmt->toDateString() >= $startStr
            && $h->effective_tmt->toDateString() <= $asOfStr)->values();

        $later = $histories->filter(fn ($h) => $h->effective_tmt->toDateString() > $asOfStr)->values();

        return new KgbRankResolution(
            $inForce->rank_name, $inForce->grade, $inForce, $asOf, $start, $years,
            $changes, $later, false, null
        );
    }

    /**
     * Menyimpan snapshot pangkat/golongan ke catatan KGB. KGB yang sudah selesai tidak pernah ditimpa,
     * dan snapshot lama tidak dihapus bila pangkat tidak bisa ditentukan.
     */
    public function applySnapshot(KgbRecord $record): KgbRankResolution
    {
        $date = $record->effective_tmt ?? $record->planned_tmt;
        $resolution = $this->resolve($record->employee, $date);

        if ($record->status === KgbStatus::Selesai || $resolution->needsVerification) {
            return $resolution;
        }

        $record->update([
            'rank_name_used' => $resolution->rankName,
            'grade_used' => $resolution->grade,
        ]);

        return $resolution;
    }

    private function verify(CarbonImmutable $asOf, CarbonImmutable $start, int $years, string $reason): KgbRankResolution
    {
        return new KgbRankResolution(null, null, null, $asOf, $start, $years, collect(), collect(), true, $reason);
    }
}
