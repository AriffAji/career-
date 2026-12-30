<?php

namespace App\Services;

use App\Enums\PromotionStatus;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\PromotionRecord;
use App\Models\SalaryTableRow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Monitoring kenaikan pangkat. Hanya fakta dari database; tidak memperkirakan jadwal
 * atau menyimpulkan kelayakan (syarat dan jadwal dicatat manual oleh administrator).
 */
class PromotionMonitoringService
{
    /** @param array{q?: ?string, department?: ?int, grade?: ?string, plan?: ?string, month?: ?int, year?: ?int} $filters */
    public function overview(array $filters, ?CarbonInterface $today = null, int $perPage = 15): LengthAwarePaginator
    {
        $today = $this->day($today);
        $open = PromotionStatus::openValues();

        $paginator = $this->baseQuery()
            ->withMax(['rankHistories as last_rank_tmt' => fn ($q) => $q->whereDate('effective_tmt', '<=', $today->toDateString())], 'effective_tmt')
            ->with(['department', 'organizationalUnit', 'promotionRecords' => fn ($q) => $q->where('status', '!=', PromotionStatus::Dibatalkan->value)])
            ->when($this->like($filters), fn ($q, $like) => $q
                ->where(fn ($w) => $w->where('nip', 'like', $like)->orWhere('full_name', 'like', $like)))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['grade'] ?? null, fn ($q, $v) => $q
                ->whereRaw("lower(replace(grade, ' ', '')) = ?", [strtolower(preg_replace('/\s+/', '', $v))]))
            ->when($filters['plan'] ?? null, function ($q, $plan) use ($open) {
                if ($plan === 'belum_ada') {
                    $q->whereDoesntHave('promotionRecords', fn ($r) => $r->whereIn('status', $open));
                } else {
                    $q->whereHas('promotionRecords', fn ($r) => $r->where('status', $plan));
                }
            })
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereHas('promotionRecords', fn ($r) => $r
                ->where('status', '!=', PromotionStatus::Dibatalkan->value)->whereYear('planned_tmt', $v)))
            ->when($filters['month'] ?? null, fn ($q, $v) => $q->whereHas('promotionRecords', fn ($r) => $r
                ->where('status', '!=', PromotionStatus::Dibatalkan->value)->whereMonth('planned_tmt', $v)))
            ->orderByRaw('last_rank_tmt is null')
            ->orderBy('last_rank_tmt')
            ->orderBy('full_name')
            ->paginate($perPage)
            ->withQueryString();

        return $paginator->through(function (Employee $e) use ($today) {
            $last = $e->last_rank_tmt ? CarbonImmutable::parse($e->last_rank_tmt) : $this->fallbackTmt($e);
            $since = $e->pns_tmt ?? $e->cpns_tmt;

            return [
                'employee' => $e,
                'last_tmt' => $last,
                'in_rank' => $this->duration($last, $today),
                'service' => $this->duration($since ? CarbonImmutable::instance($since) : null, $today),
                'plan' => $e->promotionRecords->first(fn ($r) => $r->status->isOpen()),
            ];
        });
    }

    /** @return array{total: int, with_plan: int, without_plan: int} */
    public function summary(): array
    {
        $total = $this->baseQuery()->count();
        $with = $this->baseQuery()
            ->whereHas('promotionRecords', fn ($r) => $r->whereIn('status', PromotionStatus::openValues()))
            ->count();

        return ['total' => $total, 'with_plan' => $with, 'without_plan' => $total - $with];
    }

    /** Fakta pangkat satu pegawai. @return array{rank_name: ?string, grade: ?string, last_tmt: ?CarbonImmutable, in_rank: ?string, service: ?string, service_since: ?CarbonImmutable} */
    public function facts(Employee $employee, ?CarbonInterface $today = null): array
    {
        $today = $this->day($today);
        $history = $this->lastHistory($employee, $today);
        $since = $employee->pns_tmt ?? $employee->cpns_tmt;
        $last = $history ? CarbonImmutable::instance($history->effective_tmt) : $this->fallbackTmt($employee);

        return [
            'rank_name' => $history?->rank_name ?? $employee->rank_name,
            'grade' => $history?->grade ?? $employee->grade,
            'last_tmt' => $last,
            'in_rank' => $this->duration($last, $today),
            'service' => $this->duration($since ? CarbonImmutable::instance($since) : null, $today),
            'service_since' => $since ? CarbonImmutable::instance($since) : null,
        ];
    }

    /** @param array{planned_tmt: string, target_rank_name?: ?string, target_grade?: ?string, notes?: ?string} $data */
    public function createPlan(Employee $employee, array $data, ?CarbonInterface $today = null): PromotionRecord
    {
        $today = $this->day($today);

        if ($employee->employment_type === 'PPPK') {
            throw ValidationException::withMessages(['planned_tmt' => 'PPPK tidak dicatat di modul ini (aturan belum dikonfirmasi).']);
        }

        $planned = CarbonImmutable::parse($data['planned_tmt'])->startOfDay();
        $facts = $this->facts($employee, $today);

        if ($facts['last_tmt'] && $planned->lte($facts['last_tmt'])) {
            throw ValidationException::withMessages([
                'planned_tmt' => 'TMT rencana harus setelah TMT pangkat terakhir ('.$facts['last_tmt']->format('d-m-Y').').',
            ]);
        }

        $existing = PromotionRecord::query()->where('employee_id', $employee->id)
            ->whereIn('status', PromotionStatus::openValues())->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'planned_tmt' => 'Sudah ada rencana yang masih berjalan ('.$existing->planned_tmt->format('d-m-Y').', '
                    .$existing->status->label().'). Selesaikan atau batalkan dulu.',
            ]);
        }

        $targetGrade = filled($data['target_grade'] ?? null) ? SalaryTableRow::normalizeGrade($data['target_grade']) : null;

        return PromotionRecord::create([
            'employee_id' => $employee->id,
            'planned_tmt' => $planned->toDateString(),
            'status' => PromotionStatus::Direncanakan->value,
            'old_rank_name' => $facts['rank_name'],
            'old_grade' => $facts['grade'],
            'new_rank_name' => filled($data['target_rank_name'] ?? null) ? trim($data['target_rank_name']) : null,
            'new_grade' => $targetGrade,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
        ]);
    }

    /** "4 tahun 6 bulan"; null bila tanggal awal kosong atau di masa depan. */
    public function duration(?CarbonInterface $from, CarbonInterface $to): ?string
    {
        if (! $from || $from->gt($to)) {
            return null;
        }

        $months = (int) floor($from->diffInMonths($to));
        $years = intdiv($months, 12);
        $rest = $months % 12;

        return match (true) {
            $years > 0 && $rest > 0 => "{$years} tahun {$rest} bulan",
            $years > 0 => "{$years} tahun",
            default => "{$rest} bulan",
        };
    }

    private function lastHistory(Employee $employee, CarbonImmutable $today): ?EmployeeRankHistory
    {
        return $employee->rankHistories()
            ->whereDate('effective_tmt', '<=', $today->toDateString())
            ->reorder()
            ->orderByDesc('effective_tmt')
            ->orderByDesc('id')
            ->first();
    }

    private function fallbackTmt(Employee $employee): ?CarbonImmutable
    {
        return $employee->rank_tmt ? CarbonImmutable::instance($employee->rank_tmt) : null;
    }

    private function baseQuery(): Builder
    {
        return Employee::query()
            ->where('employment_status', 'aktif')
            ->where(fn ($q) => $q->whereNull('employment_type')->orWhere('employment_type', '!=', 'PPPK'));
    }

    private function like(array $filters): ?string
    {
        $q = trim((string) ($filters['q'] ?? ''));

        return $q === '' ? null : '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
    }

    private function day(?CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date ?? now())->startOfDay();
    }
}
