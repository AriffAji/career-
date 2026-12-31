<?php

namespace App\Http\Controllers;

use App\Enums\PromotionStatus;
use App\Http\Requests\PromotionFinalizeRequest;
use App\Models\Employee;
use App\Models\RetirementRecord;
use App\Services\RetirementProcessService;
use App\Services\RetirementService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RetirementRecordController extends Controller
{
    public function __construct(private RetirementProcessService $service) {}

    public function show(Employee $employee, RetirementService $retirement)
    {
        $records = RetirementRecord::where('employee_id', $employee->id)->latest('id')->get();

        return view('retirement.show', [
            'employee' => $employee,
            'record' => $records->first(fn ($r) => $r->status !== PromotionStatus::Dibatalkan),
            'cancelled' => $records->where('status', PromotionStatus::Dibatalkan),
            'estimate' => $retirement->estimate($employee),
        ]);
    }

    public function start(Employee $employee)
    {
        $this->service->start($employee);

        return back();
    }

    public function update(Request $request, Employee $employee)
    {
        $this->service->update($this->current($employee), $request->validate([
            'effective_tmt' => ['nullable', 'date_format:Y-m-d'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'sk_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]));

        return back()->with('status', 'Data disimpan.');
    }

    public function status(Request $request, Employee $employee)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(PromotionStatus::class)]]);
        $this->service->changeStatus($this->current($employee), PromotionStatus::from($data['status']));

        return back()->with('status', 'Status diperbarui.');
    }

    public function checklist(Request $request, Employee $employee)
    {
        $data = $request->validate(['done' => ['array'], 'new_item' => ['nullable', 'string', 'max:200']]);
        $this->service->checklist($this->current($employee), $data['done'] ?? [], $data['new_item'] ?? null);

        return back()->with('status', 'Checklist disimpan.');
    }

    public function finalize(PromotionFinalizeRequest $request, Employee $employee)
    {
        $this->service->finalize($this->current($employee), $request->file('file'));

        return back()->with('status', 'Pensiun dicatat.');
    }

    private function current(Employee $employee): RetirementRecord
    {
        return RetirementRecord::where('employee_id', $employee->id)
            ->where('status', '!=', PromotionStatus::Dibatalkan->value)->latest('id')->firstOrFail();
    }
}
