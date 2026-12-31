<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use Illuminate\Support\Collection;

/**
 * Membentuk dan membaca Career Timeline. Timeline BUKAN tempat menyimpan transaksi:
 * setiap peristiwa merujuk ke tabel sumbernya dan dibentuk ulang secara idempoten.
 */
class CareerTimelineService
{
    private const ORIGIN_LABELS = [
        'awal' => 'Data awal',
        'impor' => 'Impor Excel',
        'manual' => 'Input manual',
        'kenaikan_pangkat' => 'Kenaikan pangkat',
        'kenaikan_jabatan' => 'Kenaikan jabatan',
        'koreksi' => 'Koreksi',
    ];

    /** Kolom rujukan sumber pada employee_career_events. */
    public const SOURCE_COLUMNS = [
        'rank_history_id', 'position_history_id', 'education_id',
        'kgb_record_id', 'kgb_postponement_id', 'promotion_record_id',
        'functional_position_record_id', 'retirement_record_id',
    ];

    /** Peristiwa dari data induk pegawai (TMT CPNS/PNS). */
    public function syncMaster(Employee $employee): void
    {
        $pppk = $employee->employment_type === 'PPPK';

        if ($employee->cpns_tmt) {
            $this->upsertByKey($employee, 'cpns', [
                'category' => 'cpns',
                'event_date' => $employee->cpns_tmt->toDateString(),
                'title' => $pppk ? 'Pengangkatan sebagai PPPK' : 'Pengangkatan sebagai CPNS',
                'detail' => ['TMT' => $employee->cpns_tmt->format('d-m-Y')],
            ]);
        }

        if ($employee->pns_tmt && ! $pppk) {
            $this->upsertByKey($employee, 'pns', [
                'category' => 'pns',
                'event_date' => $employee->pns_tmt->toDateString(),
                'title' => 'Pengangkatan sebagai PNS',
                'detail' => ['TMT' => $employee->pns_tmt->format('d-m-Y')],
            ]);
        }
    }

    public function syncRankHistory(EmployeeRankHistory $history): void
    {
        $label = trim(($history->rank_name ? $history->rank_name.' ' : '').'('.$history->grade.')');

        $title = match ($history->origin) {
            'kenaikan_pangkat' => 'Kenaikan pangkat menjadi '.$label,
            'koreksi' => 'Koreksi pangkat menjadi '.$label,
            default => 'Pangkat/golongan '.$label,
        };

        EmployeeCareerEvent::updateOrCreate(
            ['rank_history_id' => $history->id],
            [
                'employee_id' => $history->employee_id,
                'promotion_record_id' => $history->promotion_record_id,
                'category' => 'pangkat',
                'event_date' => $history->effective_tmt->toDateString(),
                'date_precision' => 'day',
                'title' => $title,
                'detail' => [
                    'Pangkat' => $history->rank_name ?? '-',
                    'Golongan' => $history->grade,
                    'TMT' => $history->effective_tmt->format('d-m-Y'),
                    'Asal data' => self::ORIGIN_LABELS[$history->origin] ?? $history->origin,
                ],
                'origin' => 'system',
            ]
        );
    }

    public function syncPositionHistory(EmployeePositionHistory $history): void
    {
        $promotion = $history->origin === 'kenaikan_jabatan';

        EmployeeCareerEvent::updateOrCreate(
            ['position_history_id' => $history->id],
            [
                'employee_id' => $history->employee_id,
                'category' => $promotion ? 'jabatan_fungsional' : 'perpindahan_jabatan',
                'event_date' => $history->effective_tmt->toDateString(),
                'date_precision' => 'day',
                'title' => ($promotion ? 'Kenaikan jabatan menjadi ' : 'Menjabat sebagai ').$history->position_name,
                'detail' => [
                    'Jabatan' => $history->position_name,
                    'Jenjang' => $history->position_level ?? '-',
                    'TMT' => $history->effective_tmt->format('d-m-Y'),
                    'Asal data' => self::ORIGIN_LABELS[$history->origin] ?? $history->origin,
                ],
                'origin' => 'system',
            ]
        );
    }

    /** Pendidikan hanya punya tahun lulus: tanggal peristiwa diisi pertengahan tahun, tampil sebagai tahun. */
    public function syncEducation(EmployeeEducation $education): void
    {
        if (! $education->graduation_year) {
            $this->forgetSource('education_id', $education->id);

            return;
        }

        EmployeeCareerEvent::updateOrCreate(
            ['education_id' => $education->id],
            [
                'employee_id' => $education->employee_id,
                'category' => 'pendidikan',
                'event_date' => sprintf('%04d-06-30', $education->graduation_year),
                'date_precision' => 'year',
                'title' => 'Lulus '.$education->level.($education->study_program ? ' '.$education->study_program : ''),
                'detail' => [
                    'Jenjang' => $education->level,
                    'Program studi / sekolah' => $education->study_program ?? '-',
                    'Tahun lulus' => (string) $education->graduation_year,
                    'Asal data' => self::ORIGIN_LABELS[$education->origin] ?? $education->origin,
                ],
                'origin' => 'system',
            ]
        );
    }

    /** Membentuk ulang semua peristiwa sistem satu pegawai. Peristiwa manual tidak disentuh. */
    public function rebuildEmployee(Employee $employee): void
    {
        $this->syncMaster($employee);

        foreach ($employee->rankHistories()->get() as $history) {
            $this->syncRankHistory($history);
        }
        foreach ($employee->positionHistories()->get() as $history) {
            $this->syncPositionHistory($history);
        }
        foreach ($employee->educations()->get() as $education) {
            $this->syncEducation($education);
        }
    }

    /**
     * Pintu pencatatan untuk modul lain (KGB, penundaan, pangkat, jabatan, pensiun).
     * Idempoten: memanggil dua kali untuk sumber yang sama tetap menghasilkan satu peristiwa.
     *
     * @param  array{category: string, event_date: string, title: string, detail?: array, description?: string|null}  $attributes
     */
    public function recordSource(string $column, int $sourceId, int $employeeId, array $attributes): EmployeeCareerEvent
    {
        if (! in_array($column, self::SOURCE_COLUMNS, true)) {
            throw new \InvalidArgumentException("Kolom sumber tidak dikenal: {$column}");
        }
        if (! array_key_exists($attributes['category'] ?? '', EmployeeCareerEvent::CATEGORIES)) {
            throw new \InvalidArgumentException('Kategori timeline tidak dikenal.');
        }

        return EmployeeCareerEvent::updateOrCreate(
            [$column => $sourceId],
            $attributes + ['employee_id' => $employeeId, 'date_precision' => 'day', 'origin' => 'system']
        );
    }

    /** Menghapus peristiwa timeline milik satu sumber (dipakai saat baris sumber dihapus). */
    public function forgetSource(string $column, int $sourceId): void
    {
        if (! in_array($column, self::SOURCE_COLUMNS, true)) {
            throw new \InvalidArgumentException("Kolom sumber tidak dikenal: {$column}");
        }

        EmployeeCareerEvent::where($column, $sourceId)->delete();
    }

    public function rebuildAll(): int
    {
        $count = 0;

        Employee::query()->chunkById(200, function ($employees) use (&$count) {
            foreach ($employees as $employee) {
                $this->rebuildEmployee($employee);
                $count++;
            }
        });

        return $count;
    }

    /** @param array{category?: string|null, year?: int|string|null, order?: string|null} $filters */
    public function forEmployee(Employee $employee, array $filters = []): Collection
    {
        $direction = ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return EmployeeCareerEvent::query()
            ->where('employee_id', $employee->id)
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->whereYear('event_date', $year))
            ->orderBy('event_date', $direction)
            ->orderBy('id', $direction)
            ->get();
    }

    /** Daftar tahun yang punya peristiwa, terbaru dulu (untuk filter). */
    public function availableYears(Employee $employee): Collection
    {
        return EmployeeCareerEvent::query()
            ->where('employee_id', $employee->id)
            ->get(['event_date'])
            ->map(fn ($event) => $event->event_date->year)
            ->unique()
            ->sortDesc()
            ->values();
    }

    private function upsertByKey(Employee $employee, string $key, array $attributes): void
    {
        EmployeeCareerEvent::updateOrCreate(
            ['employee_id' => $employee->id, 'dedupe_key' => $key],
            $attributes + ['date_precision' => 'day', 'origin' => 'system']
        );
    }
}
