<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\RetirementService;
use Illuminate\Http\Request;

class RetirementController extends Controller
{
    public function __construct(private RetirementService $service) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'due' => ['nullable', 'boolean'],
        ]);

        $rows = $this->service->all()
            ->when($f['month'] ?? null, fn ($c, $m) => $c->filter(fn ($r) => $r['date']?->month == $m))
            ->when($f['year'] ?? null, fn ($c, $y) => $c->filter(fn ($r) => $r['date']?->year == $y))
            ->when($f['due'] ?? null, fn ($c) => $c->filter(fn ($r) => $this->service->isDue($r['date'])));

        return view('retirement.index', ['rows' => $rows, 'f' => $f, 'service' => $this->service]);
    }

    public function apply(Employee $employee)
    {
        $date = $this->service->estimate($employee)['date'];
        abort_unless($date && $employee->employment_type !== 'PPPK', 422);
        $employee->forceFill(['retirement_date' => $date])->save();

        return back()->with('status', 'Tanggal pensiun diperbarui.');
    }

    public function contract(Request $request, Employee $employee)
    {
        $data = $request->validate(['extend' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->service->decide($employee, (bool) $data['extend'], $data['note'] ?? null);

        return back()->with('status', 'Keputusan kontrak dicatat.');
    }
}
