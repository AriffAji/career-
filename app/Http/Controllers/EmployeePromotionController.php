<?php

namespace App\Http\Controllers;

use App\Enums\PromotionStatus;
use App\Http\Requests\PromotionPlanRequest;
use App\Models\Employee;
use App\Services\PromotionMonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EmployeePromotionController extends Controller
{
    public function __construct(private PromotionMonitoringService $monitoring) {}

    public function show(Employee $employee): View
    {
        $records = $employee->promotionRecords()->get();

        return view('employees.promotion', [
            'employee' => $employee,
            'facts' => $this->monitoring->facts($employee),
            'histories' => $employee->rankHistories()->reorder()->orderByDesc('effective_tmt')->orderByDesc('id')->get(),
            'records' => $records,
            'hasOpenPlan' => $records->contains(fn ($r) => $r->status->isOpen()),
            'isPppk' => $employee->employment_type === 'PPPK',
        ]);
    }

    public function store(PromotionPlanRequest $request, Employee $employee): RedirectResponse
    {
        $this->monitoring->createPlan($employee, $request->validated());

        return redirect()->route('employees.promotion.show', $employee)
            ->with('status', 'Rencana kenaikan pangkat dicatat. Pangkat dan riwayat pangkat belum berubah.');
    }
}
