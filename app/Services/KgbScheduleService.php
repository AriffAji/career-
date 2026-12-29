<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\KgbStatusHistory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung jadwal KGB. Aturan siklus bersifat konfigurasi dan harus diverifikasi
 * terhadap ketentuan yang berlaku; kelas ini tidak mengarang aturan kepegawaian.
 */
class KgbScheduleService
{
    /** Siklus (tahun): pengaturan aplikasi, lalu config. Nilai tidak masuk akal diabaikan. */
    public function cycleYears(): int
    {
        $default = (int) config('career.kgb_cycle_years', 2);
        $value = (int) ApplicationSetting::getValue('kgb.cycle_years', $default);

        return ($value >= 1 && $value <= 10) ? $value : $default;
    }

    /**
     * Deret jadwal dari satu TMT dasar. Murni hitungan, tidak menyentuh database.
     * Setiap tanggal dihitung dari dasar (bukan dari tanggal sebelumnya) agar 29 Februari tidak bergeser.
     *
     * @return array<int, CarbonImmutable>
     */
    public function series(CarbonInterface $base, int $count, ?int $cycleYears = null): array
    {
        $cycle = $cycleYears ?? $this->cycleYears();
        $start = CarbonImmutable::instance($base)->startOfDay();

        $dates = [];
        for ($i = 1; $i <= $count; $i++) {
            $dates[] = $start->addYearsNoOverflow($cycle * $i);
        }

        return $dates;
    }

    public function calculate(Employee $employee, ?CarbonInterface $today = null): KgbScheduleResult
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $cycle = $this->cycleYears();

        if ($employee->employment_type === 'PPPK') {
            return $this->verify($cycle, 'PPPK tidak dihitung otomatis: aturan KGB untuk PPPK belum dikonfirmasi.');
        }

        $last = KgbRecord::query()
            ->where('employee_id', $employee->id)
            ->where('status', '!=', KgbStatus::Dibatalkan->value)
            ->orderByDesc('planned_tmt')
            ->orderByDesc('id')
            ->first();

        if ($last === null) {
            return $this->fromTmtPns($employee, $cycle, $today);
        }

        return match ($last->status) {
            KgbStatus::Ditunda => $this->afterPostponement($last, $cycle, $today),
            KgbStatus::Selesai => $this->afterRealized($last, $cycle, $today),
            default => $this->result(
                CarbonImmutable::instance($last->planned_tmt), 'jadwal_berjalan', $cycle, $today, open: $last
            ),
        };
    }

    /**
     * Membuat catatan jadwal berikutnya (status upcoming) bila perlu. Idempoten.
     * Jadwal hasil penundaan dibuat pada Hari 18, bukan di sini.
     */
    public function ensureNextRecord(Employee $employee, ?CarbonInterface $today = null): ?KgbRecord
    {
        $result = $this->calculate($employee, $today);

        if ($result->needsVerification
            || $result->openRecord !== null
            || ! in_array($result->basis, ['tmt_pns', 'kgb_sebelumnya'], true)) {
            return null;
        }

        return DB::transaction(function () use ($employee, $result) {
            $existing = KgbRecord::query()
                ->where('employee_id', $employee->id)
                ->whereDate('planned_tmt', $result->date->toDateString())
                ->where('status', '!=', KgbStatus::Dibatalkan->value)
                ->first();

            if ($existing) {
                return $existing;
            }

            $record = KgbRecord::create([
                'employee_id' => $employee->id,
                'previous_record_id' => $result->fromRecord?->id,
                'basis_type' => $result->basis,
                'cycle_years' => $result->cycleYears,
                'planned_tmt' => $result->date->toDateString(),
                'status' => KgbStatus::Upcoming->value,
            ]);

            KgbStatusHistory::create([
                'kgb_record_id' => $record->id,
                'from_status' => null,
                'to_status' => KgbStatus::Upcoming->value,
                'note' => 'Jadwal dibuat otomatis oleh sistem.',
                'changed_at' => now(),
            ]);

            return $record;
        });
    }

    private function fromTmtPns(Employee $employee, int $cycle, CarbonImmutable $today): KgbScheduleResult
    {
        if (! $employee->pns_tmt) {
            return $this->verify($cycle, 'TMT PNS belum diisi; jadwal KGB pertama tidak bisa dihitung.');
        }

        $date = CarbonImmutable::instance($employee->pns_tmt)->startOfDay()->addYearsNoOverflow($cycle);

        if ($date->lt($today)) {
            return $this->verify(
                $cycle,
                'Belum ada riwayat KGB, sedangkan hitungan dari TMT PNS sudah lewat. Catat KGB yang pernah ditetapkan agar siklus benar.',
                $date,
            );
        }

        return $this->result($date, 'tmt_pns', $cycle, $today);
    }

    private function afterPostponement(KgbRecord $last, int $cycle, CarbonImmutable $today): KgbScheduleResult
    {
        $postponement = $last->postponements()->orderByDesc('id')->first();

        if (! $postponement) {
            return $this->verify($cycle, 'KGB berstatus ditunda tetapi belum ada catatan penundaan.');
        }

        return $this->result(
            CarbonImmutable::instance($postponement->postponed_tmt), 'penundaan', $cycle, $today,
            from: $last, note: 'Jadwal mengikuti TMT hasil penundaan terbaru.'
        );
    }

    private function afterRealized(KgbRecord $last, int $cycle, CarbonImmutable $today): KgbScheduleResult
    {
        if (! $last->effective_tmt) {
            return $this->verify($cycle, 'KGB berstatus selesai tetapi TMT efektif kosong.');
        }

        $date = CarbonImmutable::instance($last->effective_tmt)->startOfDay()->addYearsNoOverflow($cycle);

        return $this->result($date, 'kgb_sebelumnya', $cycle, $today, from: $last);
    }

    private function result(
        CarbonImmutable $date,
        string $basis,
        int $cycle,
        CarbonImmutable $today,
        ?KgbRecord $from = null,
        ?KgbRecord $open = null,
        ?string $note = null,
    ): KgbScheduleResult {
        return new KgbScheduleResult($date, $basis, $from, $open, false, $note, $date->lt($today), $cycle);
    }

    private function verify(int $cycle, string $reason, ?CarbonImmutable $date = null): KgbScheduleResult
    {
        return new KgbScheduleResult($date, null, null, null, true, $reason, false, $cycle);
    }

        /** Perkiraan jadwal berikutnya dari TMT PNS. Hanya untuk urutan prioritas, tidak pernah disimpan. */
    public function estimateNext(Employee $employee, ?CarbonInterface $today = null): ?CarbonImmutable
    {
        if (! $employee->pns_tmt) {
            return null;
        }

        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $cycle = $this->cycleYears();
        $base = CarbonImmutable::instance($employee->pns_tmt)->startOfDay();

        for ($i = 1; $i <= 60; $i++) {
            $date = $base->addYearsNoOverflow($cycle * $i);
            if ($date->gte($today)) {
                return $date;
            }
        }

        return null;
    }
}
