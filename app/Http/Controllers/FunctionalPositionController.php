<?php

namespace App\Http\Controllers;

use App\Enums\PromotionStatus;
use App\Http\Requests\FunctionalPositionRequest;
use App\Http\Requests\PromotionFinalizeRequest;
use App\Models\Employee;
use App\Models\FunctionalPositionRecord as Record;
use App\Models\PositionRequirement;
use App\Services\FunctionalPositionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FunctionalPositionController extends Controller
{
    public function __construct(private FunctionalPositionService $service) {}

    public function store(FunctionalPositionRequest $request, Employee $employee)
    {
        $record = $this->service->create($employee, $request->validated());

        return redirect()->route('employees.jabatan.show', [$employee, $record]);
    }

    public function show(Employee $employee, Record $record)
    {
        $this->owned($employee, $record);

        return view('positions.record', compact('employee', 'record'));
    }

    public function update(FunctionalPositionRequest $request, Employee $employee, Record $record)
    {
        $this->owned($employee, $record);
        $this->service->update($record, $request->validated());

        return back()->with('status', 'Data disimpan.');
    }

    public function status(Request $request, Employee $employee, Record $record)
    {
        $this->owned($employee, $record);
        $data = $request->validate(['status' => ['required', Rule::enum(PromotionStatus::class)]]);
        $this->service->changeStatus($record, PromotionStatus::from($data['status']));

        return back()->with('status', 'Status diperbarui.');
    }

    public function checklist(Request $request, Employee $employee, Record $record)
    {
        $this->owned($employee, $record);
        $this->service->saveChecklist($record, $request->input('done', []));

        return back()->with('status', 'Checklist disimpan.');
    }

    public function finalize(PromotionFinalizeRequest $request, Employee $employee, Record $record)
    {
        $this->owned($employee, $record);
        $this->service->finalize($record, $request->file('file'));

        return back()->with('status', 'Kenaikan jabatan selesai dicatat.');
    }

    public function requirements()
    {
        return view('positions.requirements', ['items' => PositionRequirement::orderBy('id')->get()]);
    }

    public function storeRequirement(Request $request)
    {
        PositionRequirement::create($request->validate(['name' => ['required', 'max:200', 'unique:position_requirements,name']]));

        return back();
    }

    public function toggleRequirement(PositionRequirement $requirement)
    {
        $requirement->update(['is_active' => ! $requirement->is_active]);

        return back();
    }

    private function owned(Employee $employee, Record $record): void
    {
        abort_unless((int) $record->employee_id === $employee->id, 404);
    }
}
