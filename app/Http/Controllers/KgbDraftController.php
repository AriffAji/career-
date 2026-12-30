<?php

namespace App\Http\Controllers;

use App\Enums\KgbStatus;
use App\Http\Requests\KgbDraftRequest;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\GeneratedDocument;
use App\Models\KgbRecord;
use App\Services\DocumentGenerationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class KgbDraftController extends Controller
{
    public function __construct(private DocumentGenerationService $docs) {}

    public function show(Request $request, Employee $employee, KgbRecord $record): View
    {
        $this->owned($employee, $record);

        $templates = DocumentTemplate::query()->where('type', 'kgb')->where('is_active', true)->orderByDesc('id')->get();
        $selected = $templates->firstWhere('id', (int) $request->query('template')) ?? $templates->first();

        $preview = null;
        $previewError = null;
        if ($selected) {
            try {
                $preview = $this->docs->preview($record, $selected);
            } catch (\Throwable $e) {
                $previewError = $e->getMessage();
            }
        }

        return view('employees.kgb-draft', [
            'employee' => $employee,
            'record' => $record,
            'templates' => $templates,
            'selected' => $selected,
            'preview' => $preview,
            'previewError' => $previewError,
            'history' => $record->generatedDocuments()->with('template')->get(),
        ]);
    }

    public function generate(KgbDraftRequest $request, Employee $employee, KgbRecord $record): RedirectResponse
    {
        $this->owned($employee, $record);

        $template = DocumentTemplate::findOrFail($request->validated('template_id'));
        $this->docs->generate($record, $template);

        return redirect()->route('employees.kgb.draft', [$employee, $record, 'template' => $template->id])
            ->with('status', 'Draft dibuat. Periksa isinya sebelum dipakai; draft sebelumnya tetap tersimpan.');
    }

    public function download(Employee $employee, KgbRecord $record, GeneratedDocument $generated): Response
    {
        $this->owned($employee, $record);
        abort_unless($generated->kgb_record_id === $record->id, 404);

        $path = Storage::disk('local')->path($generated->stored_path);
        abort_unless(is_file($path), 404);

        $name = 'Draft_KGB_'.Str::slug($employee->full_name, '_').'_'.$record->planned_tmt->format('Y-m-d').'_'.$generated->id.'.docx';

        return response()->download($path, $name);
    }

    private function owned(Employee $employee, KgbRecord $record): void
    {
        abort_unless($record->employee_id === $employee->id, 404);
        abort_if($record->status === KgbStatus::Dibatalkan, 404);
    }
}
