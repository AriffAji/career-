<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\KgbRecord;
use App\Models\SalaryTable;
use App\Models\SalaryTableRow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Mencari nominal gaji pokok dari tabel gaji yang berlaku pada tanggal efektif.
 * Tidak pernah membuat atau menebak nominal.
 */
class SalaryService
{
    public function lookupMode(): string
    {
        $default = (string) config('career.salary_lookup_mode', 'exact');
        $value = (string) ApplicationSetting::getValue('salary.lookup_mode', $default);

        return in_array($value, ['exact', 'nearest_lower'], true) ? $value : 'exact';
    }

    /** @return Collection<int, SalaryTable> */
    public function effectiveTables(CarbonInterface $date): Collection
    {
        $day = CarbonImmutable::instance($date)->toDateString();

        return SalaryTable::query()
            ->whereDate('effective_from', '<=', $day)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $day))
            ->get();
    }

    public function lookup(?string $grade, ?int $serviceYears, CarbonInterface $date): SalaryLookup
    {
        if ($grade === null || trim($grade) === '') {
            return $this->verify('Golongan belum ditentukan.');
        }
        if ($serviceYears === null || $serviceYears < 0) {
            return $this->verify('Masa kerja golongan belum ditentukan.');
        }

        $tables = $this->effectiveTables($date);
        $day = CarbonImmutable::instance($date)->format('d-m-Y');

        if ($tables->isEmpty()) {
            return $this->verify('Belum ada tabel gaji yang berlaku pada '.$day.'. Impor tabel gaji terlebih dahulu.');
        }
        if ($tables->count() > 1) {
            return $this->verify('Lebih dari satu tabel gaji berlaku pada '.$day.' ('
                .$tables->map(fn ($t) => $t->name.' '.$t->version)->implode(', ').'). Periksa tanggal berlaku tiap versi.');
        }

        $table = $tables->first();
        $normalized = SalaryTableRow::normalizeGrade($grade);

        $row = $table->rows()->where('grade', $normalized)->where('service_years', $serviceYears)->first();
        if ($row) {
            return new SalaryLookup($row->amount, $table, $row, false, null);
        }

        if ($this->lookupMode() === 'nearest_lower') {
            $lower = $table->rows()->where('grade', $normalized)->where('service_years', '<', $serviceYears)
                ->orderByDesc('service_years')->first();

            if ($lower) {
                return new SalaryLookup($lower->amount, $table, $lower, false,
                    'Tidak ada baris masa kerja '.$serviceYears.' tahun; memakai '.$lower->service_years.' tahun (mode nearest_lower).', true);
            }
        }

        return $this->verify('Tidak ada nominal untuk golongan '.$normalized.' masa kerja '.$serviceYears
            .' tahun pada tabel gaji "'.$table->name.' '.$table->version.'".');
    }

    /**
     * Menyimpan snapshot tabel dan nominal baru ke catatan KGB. Tidak menyentuh KGB yang sudah selesai,
     * dan tidak mengubah apa pun bila nominal tidak bisa ditentukan.
     */
    public function applyToRecord(KgbRecord $record, ?int $serviceYears): SalaryLookup
    {
        $lookup = $this->lookup($record->grade_used, $serviceYears, $record->effective_tmt ?? $record->planned_tmt);

        if ($record->status === KgbStatus::Selesai || $lookup->needsVerification) {
            return $lookup;
        }

        $record->update([
            'salary_table_id' => $lookup->table->id,
            'service_years_used' => $serviceYears,
            'new_salary' => $lookup->amount,
        ]);

        return $lookup;
    }

    private function verify(string $reason): SalaryLookup
    {
        return new SalaryLookup(null, null, null, true, $reason);
    }
}
