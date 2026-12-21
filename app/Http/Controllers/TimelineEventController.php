<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use Illuminate\Contracts\View\View;

class TimelineEventController extends Controller
{
    public function show(Employee $employee, EmployeeCareerEvent $event): View
    {
        // Peristiwa harus milik pegawai pada URL; selain itu dianggap tidak ada.
        abort_unless($event->employee_id === $employee->id, 404);

        return view('employees.timeline-event', [
            'employee' => $employee,
            'event' => $event,
            'category' => EmployeeCareerEvent::CATEGORIES[$event->category] ?? null,
        ]);
    }
}
