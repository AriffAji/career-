<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\FunctionalPositionRecord;
use App\Models\KgbRecord;
use App\Models\PromotionRecord;
use App\Models\RetirementRecord;
use Illuminate\Support\Collection;

class DashboardSummaryService
{
    public const TYPES = ['KGB', 'Kenaikan pangkat', 'Kenaikan jabatan', 'Pensiun'];

    public function __construct(private RetirementService $retirement) {}

    public function summary(array $filters = []): array
    {
        $month = min(12, max(1, (int) ($filters['month'] ?? 0) ?: now()->month));
        $year = (int) ($filters['year'] ?? 0) ?: now()->year;
        $type = in_array($filters['type'] ?? null, self::TYPES, true) ? $filters['type'] : null;
        $status = $filters['status'] ?? null;

        $rows = $this->rows()
            ->when($filters['department'] ?? null, fn ($c, $id) => $c->where('department', (int) $id))
            ->when($filters['unit'] ?? null, fn ($c, $id) => $c->where('unit', (int) $id))
            ->when($type, fn ($c) => $c->where('type', $type))
            ->when($status === 'selesai', fn ($c) => $c->where('done', true))
            ->when($status === 'belum', fn ($c) => $c->where('done', false));

        $inMonth = fn ($r, $m) => $r['date'] && $r['date']->year === $year && $r['date']->month === $m;
        $people = Employee::query()
            ->when($filters['department'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($filters['unit'] ?? null, fn ($q, $id) => $q->where('organizational_unit_id', $id));

        return [
            'month' => $month,
            'year' => $year,
            'total' => (clone $people)->count(),
            'active' => (clone $people)->active()->count(),
            'groups' => collect($type ? [$type] : self::TYPES)->mapWithKeys(fn ($t) => [
                $t => $rows->where('type', $t)->filter(fn ($r) => $inMonth($r, $month))->sortBy('date')->values(),
            ])->all(),
            'chart' => collect(range(1, 12))->map(function ($m) use ($rows, $inMonth) {
                $items = $rows->filter(fn ($r) => $inMonth($r, $m));

                return ['month' => $m, 'plan' => $items->count(), 'done' => $items->where('done', true)->count()];
            }),
            // Lewat tanggal dan belum selesai, atau pengurusan yang belum punya TMT.
            'pending' => $rows->filter(fn ($r) => ! $r['done'] && $r['state'] !== 'ditunda'
                && (! $r['date'] || $r['date']->lt(today())))->sortBy('date')->values(),
            'kgbSoon' => $rows->filter(fn ($r) => $r['type'] === 'KGB' && ! $r['done'] && $r['state'] !== 'ditunda'
                && $r['date'] && $r['date']->gte(today()) && $r['date']->lte(today()->addMonthsNoOverflow(3)))
                ->sortBy('date')->values(),
        ];
    }

    private function rows(): Collection
    {
        return $this->records('KGB', KgbRecord::class, 'employees.kgb.show')
            ->concat($this->records('Kenaikan pangkat', PromotionRecord::class, 'employees.promotion.show'))
            ->concat($this->records('Kenaikan jabatan', FunctionalPositionRecord::class, 'employees.position.show'))
            ->concat($this->retirements());
    }

    private function records(string $type, string $model, string $route): Collection
    {
        return $model::with('employee')->get()->toBase()
            ->filter(fn ($r) => $r->status->value !== 'dibatalkan')
            ->map(fn ($r) => $this->row($type, $r->employee, $r->effective_tmt ?? $r->planned_tmt,
                $r->status->value, route($route, $r->employee_id)));
    }

    private function retirements(): Collection
    {
        $finished = RetirementRecord::with('employee')->where('status', 'selesai')->get()->toBase()->pluck('employee');

        return $this->retirement->all()->toBase()->pluck('employee')->concat($finished)->unique('id')
            ->map(function (Employee $e) {
                $estimate = $this->retirement->estimate($e);

                return $this->row('Pensiun', $e, $estimate['date'],
                    $estimate['basis'] === 'SK pensiun' ? 'selesai' : 'perkiraan',
                    route('employees.retirement.show', $e));
            })
            ->filter(fn ($r) => $r['date'] !== null);
    }

    private function row(string $type, Employee $e, $date, string $state, string $url): array
    {
        return [
            'type' => $type, 'name' => $e->full_name, 'date' => $date, 'state' => $state,
            'done' => $state === 'selesai', 'url' => $url,
            'department' => (int) $e->department_id, 'unit' => (int) $e->organizational_unit_id,
        ];
    }
}
