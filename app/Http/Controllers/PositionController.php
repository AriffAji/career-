<?php

namespace App\Http\Controllers;

use App\Http\Requests\PositionNeedRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PositionNeed;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'integer'],
        ]);

        $employees = Employee::where('employment_status', 'aktif')
            ->with('department', 'positionHistories')
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($w) => $w
                ->where('full_name', 'like', "%{$q}%")
                ->orWhere('nip', 'like', "%{$q}%")
                ->orWhere('position_name', 'like', "%{$q}%")))
            ->when($filters['department'] ?? null, fn ($query, $id) => $query->where('department_id', $id))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('positions.index', [
            'employees' => $employees,
            'filters' => $filters,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function show(Employee $employee)
    {
        return view('positions.show', [
            'employee' => $employee,
            'histories' => $employee->positionHistories()->reorder()->orderByDesc('effective_tmt')->get(),
        ]);
    }

    public function needs()
    {
        return view('positions.needs', [
            'needs' => PositionNeed::with('department')->orderBy('department_id')->orderBy('position_name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function storeNeed(PositionNeedRequest $request)
    {
        $data = $request->validated();

        PositionNeed::updateOrCreate(
            [
                'department_id' => $data['department_id'],
                'position_name' => trim($data['position_name']),
                'position_level' => trim($data['position_level'] ?? ''),
            ],
            ['required_count' => $data['required_count'], 'notes' => $data['notes'] ?? null],
        );

        return back()->with('status', 'Kebutuhan formasi disimpan.');
    }

    public function destroyNeed(PositionNeed $need)
    {
        $need->delete();

        return back()->with('status', 'Kebutuhan formasi dihapus.');
    }
}
