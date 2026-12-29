<?php

namespace App\Http\Controllers;

use App\Http\Requests\KgbPostponementRequest;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Services\KgbPostponementService;
use App\Services\KgbScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

use App\Http\Requests\KgbManualScheduleRequest;
use App\Services\KgbScheduleImportService;
use Carbon\CarbonImmutable;

class EmployeeKgbController extends Controller
{
    public function __construct(
        private KgbScheduleService $schedule,
        private KgbPostponementService $postponements,
    ) {}

    public function show(Employee $employee): View
    {
        $records = $employee->kgbRecords()
            ->with(['postponements.document', 'statusHistories'])
            ->get();

        return view('employees.kgb', [
            'employee' => $employee,
            'result' => $this->schedule->calculate($employee),
            'records' => $records,
            'blocked' => $records->mapWithKeys(fn ($r) => [$r->id => $this->postponements->blockReason($r)]),
        ]);
    }

    public function ensure(Employee $employee): RedirectResponse
    {
        $record = $this->schedule->ensureNextRecord($employee);

        return redirect()->route('employees.kgb.show', $employee)->with(
            'status',
            $record ? 'Catatan jadwal KGB tersedia.' : 'Tidak ada jadwal baru yang bisa dibuat otomatis.'
        );
    }

    public function postpone(KgbPostponementRequest $request, Employee $employee, KgbRecord $record): RedirectResponse
    {
        abort_unless($record->employee_id === $employee->id, 404);

        $this->postponements->postpone($record, $request->validated(), $request->file('file'));

        return redirect()->route('employees.kgb.show', $employee)
            ->with('status', 'Penundaan KGB dicatat. Jadwal awal tetap tersimpan.');
    }

    public function storeSchedule(KgbManualScheduleRequest $request, Employee $employee, KgbScheduleImportService $importer): RedirectResponse
    {
        $result = $importer->recordOne(
            $employee,
            CarbonImmutable::parse($request->validated('planned_tmt')),
            $request->validated('note'),
            $request->boolean('verified'),
        );

        $back = redirect()->route('employees.kgb.show', $employee);

        return $result['ok']
            ? $back->with('status', $result['message'])
            : $back->withErrors(['planned_tmt' => $result['message']])->withInput();
    }
}
