<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\Employee;
use App\Models\KgbRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class KgbMonitoringService
{
    public function __construct(private KgbScheduleService $schedule) {}

    /** @param array{q?: ?string, month?: ?int, year?: ?int, department?: ?int, status?: ?string} $filters */
    public function schedules(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return KgbRecord::query()
            ->with(['employee.department', 'employee.organizationalUnit'])
            ->where('status', '!=', KgbStatus::Dibatalkan->value)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear('planned_tmt', $v))
            ->when($filters['month'] ?? null, fn ($q, $v) => $q->whereMonth('planned_tmt', $v))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $v)))
            ->when($this->like($filters), fn ($q, $like) => $q->whereHas('employee', fn ($e) => $e
                ->where(fn ($w) => $w->where('nip', 'like', $like)->orWhere('full_name', 'like', $like))))
            ->orderBy('planned_tmt')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Pegawai yang belum punya catatan KGB, diurutkan menurut perkiraan terdekat.
     * Perkiraan hanya untuk urutan dan tidak pernah disimpan.
     *
     * @return LengthAwarePaginator<int, array{employee: Employee, estimate: ?CarbonImmutable}>
     */
    public function queue(array $filters, ?CarbonInterface $today = null, int $perPage = 15): LengthAwarePaginator
    {
        $rows = $this->queueQuery($filters)->with(['department', 'organizationalUnit'])->get()
            ->map(fn (Employee $e) => ['employee' => $e, 'estimate' => $this->schedule->estimateNext($e, $today)]);

        if (! empty($filters['year']) || ! empty($filters['month'])) {
            $rows = $rows->filter(fn ($r) => $r['estimate']
                && (empty($filters['year']) || $r['estimate']->year === (int) $filters['year'])
                && (empty($filters['month']) || $r['estimate']->month === (int) $filters['month']));
        }

        $rows = $rows->sort(function ($a, $b) {
            $x = $a['estimate']?->timestamp ?? PHP_INT_MAX;
            $y = $b['estimate']?->timestamp ?? PHP_INT_MAX;

            return $x <=> $y ?: strcmp((string) $a['employee']->full_name, (string) $b['employee']->full_name);
        })->values();

        $page = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => request()->query()]
        );
    }

    /** @return array{open: int, verified: int, overdue: int, queue: int} */
    public function summary(?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $open = collect(KgbStatus::cases())->filter(fn ($s) => $s->isOpen())->map(fn ($s) => $s->value)->all();
        $base = fn () => KgbRecord::query()->whereIn('status', $open);

        return [
            'open' => $base()->count(),
            'verified' => $base()->whereNotNull('verified_at')->count(),
            'overdue' => $base()->whereDate('planned_tmt', '<', $today->toDateString())->count(),
            'queue' => $this->queueQuery([])->count(),
        ];
    }

    private function queueQuery(array $filters): Builder
    {
        return Employee::query()
            ->where('employment_status', 'aktif')
            ->where(fn ($q) => $q->whereNull('employment_type')->orWhere('employment_type', '!=', 'PPPK'))
            ->whereNotIn('id', KgbRecord::query()->select('employee_id')->where('status', '!=', KgbStatus::Dibatalkan->value))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($this->like($filters), fn ($q, $like) => $q
                ->where(fn ($w) => $w->where('nip', 'like', $like)->orWhere('full_name', 'like', $like)));
    }

    private function like(array $filters): ?string
    {
        $q = trim((string) ($filters['q'] ?? ''));

        return $q === '' ? null : '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
    }
}
