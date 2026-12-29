<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeIndexRequest;
use App\Http\Requests\StoreEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Services\EmployeeManagementService;
use App\Services\EmployeeProfileService;

class EmployeeController extends Controller
{
    public function index(EmployeeIndexRequest $request)
    {
        $filters = $request->validated();

        $employees = Employee::query()
            ->with(['organizationalUnit', 'department'])
            ->search($filters['q'] ?? null)
            ->when($filters['unit'] ?? null, fn ($q, $v) => $q->where('organizational_unit_id', $v))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('employment_status', $v))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'units' => OrganizationalUnit::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses' => Employee::STATUSES,
            'filters' => $filters,
        ]);
    }

    public function show(Employee $employee, EmployeeProfileService $profile)
    {
        $employee->load(['organizationalUnit', 'department', 'rankHistories', 'positionHistories', 'educations']);

        return view('employees.show', [
            'employee' => $employee,
            'summary' => $profile->summary($employee),
            'pendingFlags' => $employee->changeFlags()->where('status', 'menunggu')->count(),
        ]);
    }

    public function create()
    {
        return view('employees.create', [
            'units' => OrganizationalUnit::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses' => Employee::STATUSES,
            'genders' => Employee::GENDERS,
            'types' => Employee::TYPES,
        ]);
    }

    public function store(StoreEmployeeRequest $request, EmployeeManagementService $service)
    {
        $employee = $service->create($request->validated());

        $redirect = redirect()
            ->route('employees.show', $employee)
            ->with('status', 'Pegawai berhasil ditambahkan.');

        if ($employee->isIncomplete()) {
            $redirect->with('warning', 'Data belum lengkap (TMT PNS, golongan, atau TMT pangkat kosong). Lengkapi sebelum dipakai untuk perhitungan KGB.');
        }

        return $redirect;
    }

}
