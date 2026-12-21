<?php

namespace App\Http\Controllers;

use App\Http\Requests\TimelineFilterRequest;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Services\CareerTimelineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\Response;

class TimelinePrintController extends Controller
{
    public function __construct(private CareerTimelineService $timeline) {}

    public function print(TimelineFilterRequest $request, Employee $employee): View
    {
        return view('employees.timeline-print', $this->data($request, $employee, false));
    }

    public function pdf(TimelineFilterRequest $request, Employee $employee): Response
    {
        $pdf = Pdf::loadView('employees.timeline-print', $this->data($request, $employee, true))
            ->setPaper('a4', 'portrait');

        $name = preg_replace('/[^A-Za-z0-9]/', '', (string) $employee->nip) ?: (string) $employee->id;

        return $pdf->download('riwayat-karier-'.$name.'.pdf');
    }

    private function data(TimelineFilterRequest $request, Employee $employee, bool $pdf): array
    {
        $filters = $request->validated();
        $employee->loadMissing(['organizationalUnit', 'department']);

        $filterText = [
            'Kategori' => isset($filters['category'])
                ? (EmployeeCareerEvent::CATEGORIES[$filters['category']]['label'] ?? $filters['category'])
                : 'Semua',
            'Tahun' => $filters['year'] ?? 'Semua',
            'Urutan' => ($filters['order'] ?? 'desc') === 'asc' ? 'Terlama dulu' : 'Terbaru dulu',
        ];

        return [
            'employee' => $employee,
            'events' => $this->timeline->forEmployee($employee, $filters),
            'filterText' => $filterText,
            'pdf' => $pdf,
        ];
    }
}
