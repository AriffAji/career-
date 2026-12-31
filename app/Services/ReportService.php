<?php

namespace App\Services;

use App\Models\FunctionalPositionRecord;
use App\Models\KgbRecord;
use App\Models\PromotionRecord;
use Illuminate\Support\Collection;

class ReportService
{
    public const TYPES = ['KGB', 'Kenaikan pangkat', 'Kenaikan jabatan', 'Pensiun'];

    public const CATEGORIES = [
        'selesai' => 'Selesai (realisasi)', 'belum' => 'Belum selesai',
        'terlambat' => 'Lewat tanggal, belum selesai', 'ditunda' => 'Ditunda',
    ];

    public function __construct(private RetirementService $retirement) {}

    public function rows(array $f): Collection
    {
        $rows = $this->records('KGB', KgbRecord::class)
            ->concat($this->records('Kenaikan pangkat', PromotionRecord::class))
            ->concat($this->records('Kenaikan jabatan', FunctionalPositionRecord::class))
            ->concat($this->retirements());

        $category = $f['category'] ?? null;

        return $rows
            ->filter(fn ($r) => $r['date'] && $r['date']->year === (int) $f['year']
                && (empty($f['month']) || $r['date']->month === (int) $f['month']))
            ->when($f['type'] ?? null, fn ($c, $t) => $c->where('type', $t))
            ->when($f['department'] ?? null, fn ($c, $d) => $c->where('department_id', (int) $d))
            ->when($category === 'selesai', fn ($c) => $c->where('done', true))
            ->when($category === 'belum', fn ($c) => $c->where('done', false))
            ->when($category === 'terlambat', fn ($c) => $c->filter(fn ($r) => ! $r['done'] && $r['state'] !== 'ditunda' && $r['date']->lt(today())))
            ->when($category === 'ditunda', fn ($c) => $c->where('state', 'ditunda'))
            ->sortBy(fn ($r) => $r['date']->format('Y-m-d').$r['name'])
            ->values();
    }

    private function records(string $type, string $model): Collection
    {
        return $model::with('employee.department')->get()->toBase()
            ->filter(fn ($r) => $r->status->value !== 'dibatalkan')
            ->map(fn ($r) => $this->row($type, $r->employee, $r->planned_tmt, $r->effective_tmt,
                $r->status->value, data_get($r, 'sk_date')));
    }

    private function retirements(): Collection
    {
        $done = \App\Models\RetirementRecord::with('employee.department')->where('status', 'selesai')->get()->toBase();

        $estimates = $this->retirement->all()->toBase()
            ->reject(fn ($r) => $done->contains('employee_id', $r['employee']->id))
            ->map(fn ($r) => $this->row('Pensiun', $r['employee'], $r['date'], null, 'perkiraan', null));

        return $estimates->concat($done->map(
            fn ($r) => $this->row('Pensiun', $r->employee, null, $r->effective_tmt, 'selesai', $r->sk_date)
        ));
    }

    private function row(string $type, $employee, $planned, $effective, string $state, $skDate): array
    {
        return [
            'type' => $type, 'nip' => $employee->nip, 'name' => $employee->full_name,
            'department' => $employee->department?->name ?? '-', 'department_id' => (int) $employee->department_id,
            'planned' => $planned, 'effective' => $effective, 'date' => $effective ?? $planned,
            'state' => $state, 'done' => $state === 'selesai', 'sk_date' => $skDate,
        ];
    }

    /** @return list<string> satu baris tabel, dipakai tampilan dan Excel */
    public static function cells(array $r): array
    {
        $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';

        return [
            $r['type'], $r['nip'], $r['name'], $r['department'], $fmt($r['planned']),
            $r['done'] ? $fmt($r['effective'] ?? $r['planned']) : '-',
            ucfirst(str_replace('_', ' ', $r['state'])), $fmt($r['sk_date']),
        ];
    }

    public const HEADINGS = ['Jenis', 'NIP', 'Nama', 'Jurusan', 'TMT rencana', 'TMT realisasi', 'Status', 'Tanggal SK'];
}
