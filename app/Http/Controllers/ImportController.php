<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMappingRequest;
use App\Http\Requests\UploadImportRequest;
use App\Models\ImportBatch;
use App\Services\EmployeeImportService;
use App\Services\ImportException;

class ImportController extends Controller
{
    public function __construct(private EmployeeImportService $service) {}

    public function index()
    {
        return view('imports.index', [
            'batches' => ImportBatch::latest()->limit(10)->get(),
        ]);
    }

    public function store(UploadImportRequest $request)
    {
        try {
            $batch = $this->service->storeUpload(
                $request->file('file'),
                (int) ($request->validated('header_row') ?? 1)
            );
        } catch (ImportException $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }

        return redirect()->route('imports.mapping', $batch);
    }

    public function mapping(ImportBatch $batch)
    {
        if ($closed = $this->redirectIfClosed($batch)) {
            return $closed;
        }

        try {
            $sheet = $this->service->readSheet($batch, 0);
        } catch (ImportException $e) {
            return redirect()->route('imports.index')->withErrors(['file' => $e->getMessage()]);
        }

        return view('imports.mapping', [
            'batch' => $batch,
            'fields' => config('employee_import.fields'),
            'options' => $this->service->headerOptions($sheet['headers']),
            'mapping' => $batch->column_mapping ?? $this->service->suggestMapping($sheet['headers']),
            'total' => $sheet['total'],
        ]);
    }

    public function saveMapping(SaveMappingRequest $request, ImportBatch $batch)
    {
        if ($closed = $this->redirectIfClosed($batch)) {
            return $closed;
        }

        $batch->update(['column_mapping' => $request->mappingData()]);

        return redirect()->route('imports.preview', $batch);
    }

    public function preview(ImportBatch $batch)
    {
        if ($closed = $this->redirectIfClosed($batch)) {
            return $closed;
        }
        if (empty($batch->column_mapping)) {
            return redirect()->route('imports.mapping', $batch);
        }

        try {
            $sheet = $this->service->readSheet($batch, config('employee_import.preview_rows'));
        } catch (ImportException $e) {
            return redirect()->route('imports.index')->withErrors(['file' => $e->getMessage()]);
        }

        $fields = config('employee_import.fields');
        $columns = array_filter(array_keys($fields), fn ($k) => ($batch->column_mapping[$k] ?? null) !== null);

        return view('imports.preview', [
            'batch' => $batch,
            'fields' => $fields,
            'columns' => array_values($columns),
            'rows' => $this->service->previewRows($batch, $sheet['rows'], $batch->column_mapping),
            'total' => $sheet['total'],
        ]);
    }

    public function cancel(ImportBatch $batch)
    {
        if ($batch->isOpen()) {
            $this->service->cancel($batch);
        }

        return redirect()->route('imports.index')->with('status', 'Impor dibatalkan. Data pegawai tidak berubah.');
    }

    private function redirectIfClosed(ImportBatch $batch)
    {
        return $batch->isOpen()
            ? null
            : redirect()->route('imports.index')->with('warning', 'Impor ini sudah tidak bisa diubah.');
    }
}
