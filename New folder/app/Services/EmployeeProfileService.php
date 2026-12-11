<?php

namespace App\Services;

use App\Models\Employee;
use Carbon\CarbonInterface;

/**
 * Menyusun ringkasan profil pegawai. Semua angka berasal dari database;
 * yang belum punya modul (KGB) dikembalikan null, bukan angka karangan.
 */
class EmployeeProfileService
{
    /** Urutan jenjang untuk menentukan pendidikan tertinggi (D4 setara S1). */
    private const EDUCATION_RANK = [
        'SD' => 1, 'SMP' => 2, 'SMA' => 3, 'SMK' => 3,
        'D1' => 4, 'D2' => 5, 'D3' => 6, 'D4' => 7, 'S1' => 7, 'S2' => 8, 'S3' => 9,
    ];

    public function summary(Employee $employee): array
    {
        $today = now()->startOfDay();

        $checklist = $this->checklist($employee);
        $missing = array_keys(array_filter($checklist, fn ($filled) => ! $filled));

        $retirement = $this->retirement($employee, $today);

        return [
            'age' => $employee->birth_date ? $this->duration($employee->birth_date, $today) : null,
            'service' => $this->service($employee, $today),
            'retirement' => $retirement,
            'retirement_status' => $this->retirementStatus($employee, $retirement),
            'highest_education' => $this->highestEducation($employee),
            'counts' => [
                'rank_histories' => $employee->rankHistories->count(),
                'rank_promotions' => $employee->rankHistories->where('origin', 'kenaikan_pangkat')->count(),
                'position_histories' => $employee->positionHistories->count(),
                'position_promotions' => $employee->positionHistories->where('origin', 'kenaikan_jabatan')->count(),
                'educations' => $employee->educations->count(),
                'kgb' => null, // diisi setelah modul KGB (Hari 16-23)
            ],
            'missing' => $missing,
            'completeness' => [
                'filled' => count($checklist) - count($missing),
                'total' => count($checklist),
            ],
        ];
    }

    /** Label => terisi atau tidak. PPPK tidak memiliki TMT PNS. */
    private function checklist(Employee $employee): array
    {
        $items = [
            'Tanggal lahir' => filled($employee->birth_date),
            'Jenis kelamin' => filled($employee->gender),
            'Jenis pegawai' => filled($employee->employment_type),
            'TMT CPNS' => filled($employee->cpns_tmt),
        ];

        if ($employee->employment_type !== 'PPPK') {
            $items['TMT PNS'] = filled($employee->pns_tmt);
        }

        return $items + [
            'Golongan ruang' => filled($employee->grade),
            'TMT pangkat' => filled($employee->rank_tmt),
            'Riwayat pangkat' => $employee->rankHistories->isNotEmpty(),
            'Jabatan' => filled($employee->position_name),
            'Unit kerja' => filled($employee->organizational_unit_id),
            'Tanggal pensiun / akhir kontrak' => filled($employee->retirement_date),
        ];
    }

    private function service(Employee $employee, CarbonInterface $today): ?array
    {
        $start = $employee->cpns_tmt ?? $employee->pns_tmt;
        if (! $start || $start->copy()->startOfDay()->greaterThan($today)) {
            return null;
        }

        return ['label' => $this->duration($start, $today), 'since' => $start];
    }

    private function retirement(Employee $employee, CarbonInterface $today): ?array
    {
        if (! $employee->retirement_date) {
            return null;
        }

        $date = $employee->retirement_date->copy()->startOfDay();
        $passed = $date->lessThanOrEqualTo($today);

        return [
            'date' => $date,
            'label' => $employee->employment_type === 'PPPK' ? 'Akhir kontrak' : 'TMT pensiun',
            'passed' => $passed,
            'remaining' => $passed ? null : $this->duration($today, $date),
        ];
    }

    private function retirementStatus(Employee $employee, ?array $retirement): string
    {
        if ($employee->employment_status === 'pensiun') {
            return 'Sudah pensiun';
        }
        if ($retirement && $retirement['passed']) {
            return 'Melewati '.mb_strtolower($retirement['label']).' (periksa status)';
        }

        return 'Belum pensiun';
    }

    private function highestEducation(Employee $employee)
    {
        return $employee->educations
            ->sortByDesc(fn ($e) => (self::EDUCATION_RANK[$e->level] ?? 0) * 10000 + (int) $e->graduation_year)
            ->first();
    }

    /** "31 tahun 11 bulan", "8 bulan", atau "kurang dari 1 bulan". */
    private function duration(CarbonInterface $from, CarbonInterface $to): string
    {
        $interval = $from->copy()->startOfDay()->diff($to->copy()->startOfDay());

        $parts = [];
        if ($interval->y > 0) {
            $parts[] = $interval->y.' tahun';
        }
        if ($interval->m > 0) {
            $parts[] = $interval->m.' bulan';
        }

        return $parts ? implode(' ', $parts) : 'kurang dari 1 bulan';
    }
}
