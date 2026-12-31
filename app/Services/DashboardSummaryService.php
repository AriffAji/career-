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
    public function __construct(private RetirementService $retirement) {}

    public function summary(): array
    {
        return [
            'total' => Employee::count(),
            'active' => Employee::active()->count(),
            'groups' => [
                'KGB' => $this->records(KgbRecord::class, 'employees.kgb.show'),
                'Kenaikan pangkat' => $this->records(PromotionRecord::class, 'employees.promotion.show'),
                'Kenaikan jabatan' => $this->records(FunctionalPositionRecord::class, 'employees.position.show'),
                'Pensiun' => $this->retirements(),
            ],
        ];
    }

    /** Tanggal acuan: TMT efektif, jika kosong TMT rencana. Yang dibatalkan tidak dihitung. */
    private function records(string $model, string $route): Collection
    {
        return $model::with('employee')->get()
            ->filter(function ($r) {
                $date = $r->effective_tmt ?? $r->planned_tmt;

                return $r->status->value !== 'dibatalkan' && $date?->isSameMonth(now(), true);
            })
            ->map(fn ($r) => [
                'name' => $r->employee->full_name,
                'date' => $r->effective_tmt ?? $r->planned_tmt,
                'done' => $r->status->value === 'selesai',
                'url' => route($route, $r->employee_id),
            ])
            ->sortBy('date')->values();
    }

    private function retirements(): Collection
    {
        $finished = RetirementRecord::with('employee')->where('status', 'selesai')->get()->pluck('employee');

        return $this->retirement->all()->pluck('employee')->concat($finished)->unique('id')
            ->map(function (Employee $e) {
                $estimate = $this->retirement->estimate($e);

                return [
                    'name' => $e->full_name,
                    'date' => $estimate['date'],
                    'done' => $estimate['basis'] === 'SK pensiun',
                    'url' => route('employees.retirement.show', $e),
                ];
            })
            ->filter(fn ($row) => $row['date']?->isSameMonth(now(), true))
            ->sortBy('date')->values();
    }
}
