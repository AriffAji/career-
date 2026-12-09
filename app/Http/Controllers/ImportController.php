<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMappingRequest;
use App\Http\Requests\UploadImportRequest;
use App\Models\ImportBatch;
use App\Services\EmployeeImportService;
use App\Services\ImportException;
use App\Services\ImportValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Http\Requests\SyncImportRequest;
use App\Models\EmployeeChangeFlag;
use App\Services\ImportSyncService;
use Throwable;

class ImportController extends Controller
{
    public function __construct(private EmployeeImportService $service) {}

    public function index()
    {
        return view('imports.index', [
            'batches' => ImportBatch::latest()->limit(10)->get(),
            'pendingFlags' => EmployeeChangeFlag::where('status', 'menunggu')->count(),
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

            DB::transaction(function () use ($request, $batch) {
                $batch->stagingRows()->delete();
                $batch->update([
                    'column_mapping' => $request->mappingData(),
                    'status' => ImportBatch::STATUS_PREVIEW,
                    'new_rows' => 0, 'changed_rows' => 0, 'unchanged_rows' => 0, 'error_rows' => 0,
                ]);
            });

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

        public function validateBatch(ImportBatch $batch, ImportValidationService $validator)
    {
        if ($closed = $this->redirectIfClosed($batch)) {
            return $closed;
        }
        if (empty($batch->column_mapping)) {
            return redirect()->route('imports.mapping', $batch);
        }

        try {
            $validator->validate($batch);
        } catch (ImportException $e) {
            return redirect()->route('imports.preview', $batch)->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('imports.report', $batch);
    }

    public function report(Request $request, ImportBatch $batch)
    {
        if ($batch->status !== ImportBatch::STATUS_VALIDATED) {
            return redirect()->route('imports.preview', $batch);
        }

        $filter = in_array($request->query('result'), ['error', 'baru', 'berubah', 'sama'], true)
            ? $request->query('result') : null;

        $rows = $batch->stagingRows()
            ->when($filter, fn ($q, $r) => $q->where('result', $r))
            ->orderBy('row_number')
            ->paginate(config('employee_import.report_per_page'))
            ->withQueryString();

        $calc = config('employee_import.calculation_fields');
        $affectsCalculation = $batch->stagingRows()->where('result', 'berubah')->get(['changes'])
            ->filter(fn ($r) => array_intersect(array_keys($r->changes ?? []), $calc))
            ->count();

        $newMasters = ['unit' => [], 'department' => []];
        $batch->stagingRows()->where('result', '!=', 'error')->get(['normalized_data'])
            ->each(function ($r) use (&$newMasters) {
                $d = $r->normalized_data ?? [];
                if (($d['unit_name'] ?? null) && ($d['organizational_unit_id'] ?? null) === null) {
                    $newMasters['unit'][$d['unit_name']] = true;
                }
                if (($d['department_name'] ?? null) && ($d['department_id'] ?? null) === null) {
                    $newMasters['department'][$d['department_name']] = true;
                }
            });

        $sameFile = ImportBatch::where('file_hash', $batch->file_hash)
            ->where('id', '!=', $batch->id)
            ->where('status', 'tersinkron')
            ->latest()->first();

        return view('imports.report', [
            'batch' => $batch,
            'rows' => $rows,
            'filter' => $filter,
            'fields' => config('employee_import.fields'),
            'calc' => $calc,
            'affectsCalculation' => $affectsCalculation,
            'newUnits' => array_keys($newMasters['unit']),
            'newDepartments' => array_keys($newMasters['department']),
            'sameFile' => $sameFile,
        ]);
    }

    public function errorReport(ImportBatch $batch): StreamedResponse
    {
        $rows = $batch->stagingRows()->where('result', 'error')->orderBy('row_number')->cursor();
        $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : (string) $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Baris Excel', 'NIP', 'Nama', 'Kesalahan'], ';');
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->row_number,
                    "\t".($row->raw_data['nip'] ?? ''),
                    $safe($row->raw_data['full_name'] ?? ''),
                    implode(' | ', $row->errors ?? []),
                ], ';');
            }
            fclose($out);
        }, 'laporan-kesalahan-impor-'.$batch->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }


    public function confirm(ImportBatch $batch, ImportSyncService $sync)
    {
        if ($guard = $this->guardValidated($batch)) {
            return $guard;
        }

        $calc = config('employee_import.calculation_fields');
        $affectsCalculation = $batch->stagingRows()->where('result', 'berubah')->get(['changes'])
            ->filter(fn ($r) => array_intersect(array_keys($r->changes ?? []), $calc))
            ->count();

        return view('imports.confirm', [
            'batch' => $batch,
            'pending' => $sync->pendingMasters($batch),
            'affectsCalculation' => $affectsCalculation,
        ]);
    }

    public function sync(SyncImportRequest $request, ImportBatch $batch, ImportSyncService $sync)
    {
        if ($guard = $this->guardValidated($batch)) {
            return $guard;
        }

        try {
            $sync->sync(
                $batch,
                $request->validated('create_units') ?? [],
                $request->validated('create_departments') ?? []
            );
        } catch (ImportException $e) {
            return redirect()->route('imports.confirm', $batch)->withErrors(['sync' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('imports.confirm', $batch)
                ->withErrors(['sync' => 'Sinkronisasi gagal dan dibatalkan. Tidak ada data yang berubah.']);
        }

        return redirect()->route('imports.result', $batch)->with('status', 'Sinkronisasi selesai.');
    }

    public function result(ImportBatch $batch)
    {
        if ($batch->status !== ImportBatch::STATUS_SYNCED) {
            return redirect()->route('imports.index');
        }

        return view('imports.result', [
            'batch' => $batch,
            'summary' => $batch->summary ?? [],
            'pendingFlags' => EmployeeChangeFlag::where('import_batch_id', $batch->id)->where('status', 'menunggu')->count(),
        ]);
    }

    private function guardValidated(ImportBatch $batch)
    {
        if (! $batch->isOpen()) {
            return redirect()->route('imports.index')->with('warning', 'Impor ini sudah tidak bisa diubah.');
        }
        if ($batch->status !== ImportBatch::STATUS_VALIDATED) {
            return redirect()->route('imports.preview', $batch);
        }

        return null;
    }
}
