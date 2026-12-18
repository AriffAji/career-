<?php

namespace App\Http\Controllers;

use App\Http\Requests\TimelineRequest;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Services\CareerTimelineService;

class TimelineController extends Controller
{
    public function show(Employee $employee, TimelineRequest $request, CareerTimelineService $timeline)
    {
        $filters = $request->validated();

        return view('employees.timeline', [
            'employee' => $employee,
            'events' => $timeline->forEmployee($employee, $filters),
            'years' => $timeline->availableYears($employee),
            'categories' => EmployeeCareerEvent::CATEGORIES,
            'filters' => $filters,
            'totalEvents' => EmployeeCareerEvent::where('employee_id', $employee->id)->count(),
        ]);
    }
}
