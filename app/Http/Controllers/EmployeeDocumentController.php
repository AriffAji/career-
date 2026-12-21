<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeDocumentRequest;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Services\EmployeeDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class EmployeeDocumentController extends Controller
{
    public function __construct(private EmployeeDocumentService $documents) {}

    public function index(Employee $employee): View
    {
        $all = $employee->documents()->orderByDesc('id')->get();

        return view('employees.documents', [
            'employee' => $employee,
            'active' => $all->whereNull('replaced_by_id'),
            'history' => $all->whereNotNull('replaced_by_id'),
            'categories' => EmployeeDocument::CATEGORIES,
        ]);
    }

    public function store(EmployeeDocumentRequest $request, Employee $employee): RedirectResponse
    {
        $this->documents->store($employee, $request->validated(), $request->file('file'));

        return redirect()->route('employees.documents.index', $employee)->with('status', 'Dokumen berhasil diunggah.');
    }

    public function replace(EmployeeDocumentRequest $request, Employee $employee, EmployeeDocument $document): RedirectResponse
    {
        $this->owned($employee, $document);
        abort_if($document->replaced_by_id, 409, 'Dokumen ini sudah pernah diganti.');

        $this->documents->replace($document, $request->validated(), $request->file('file'));

        return redirect()->route('employees.documents.index', $employee)->with('status', 'File dokumen diganti. File lama tersimpan di riwayat.');
    }

    public function download(Employee $employee, EmployeeDocument $document): Response
    {
        $this->owned($employee, $document);

        $path = Storage::disk('local')->path($document->stored_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $document->original_name);
    }

    public function preview(Employee $employee, EmployeeDocument $document): Response
    {
        $this->owned($employee, $document);
        abort_unless($document->previewable(), 404);

        $path = Storage::disk('local')->path($document->stored_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function owned(Employee $employee, EmployeeDocument $document): void
    {
        abort_unless($document->employee_id === $employee->id, 404);
    }
}
