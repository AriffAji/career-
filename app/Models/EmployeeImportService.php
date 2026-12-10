<?php

namespace App\Services;

use App\Models\ImportBatch;
use App\Support\ExcelValue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xls as XlsReader;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use Throwable;

class EmployeeImportService
{
    private const DISK = 'local';

    public function storeUpload(UploadedFile $file, int $headerRow = 1): ImportBatch
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('imports', Str::random(40).'.'.$extension, self::DISK);

        $batch = new ImportBatch([
            'file_name' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'file_hash' => hash_file('sha256', $file->getRealPath()),
            'header_row' => $headerRow,
            'status' => ImportBatch::STATUS_PREVIEW,
        ]);

        try {
            // Baca dulu: file rusak atau kosong ditolak sebelum ada catatan dibuat.
            $sheet = $this->readSheet($batch, 0);
        } catch (ImportException $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        $batch->total_rows = $sheet['total'];
        $batch->save();

        return $batch;
    }

    /**
     * @param  int|null  $dataRows  jumlah baris data yang dibaca; null = semua baris
     * @return array{headers: array<int,string>, rows: array<int,array>, total: int}
     */
    public function readSheet(ImportBatch $batch, ?int $dataRows): array
    {
        $path = Storage::disk(self::DISK)->path($batch->stored_path);
        $lastRow = $dataRows === null ? PHP_INT_MAX : $batch->header_row + $dataRows;

        try {
            $reader = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'xlsx' => new XlsxReader(),
                'xls' => new XlsReader(),
                'csv' => new CsvReader(),
                default => throw new ImportException('Jenis file tidak didukung.'),
            };
            $reader->setReadDataOnly(true);

            $info = $reader->listWorksheetInfo($path);
            $total = max(0, (int) ($info[0]['totalRows'] ?? 0) - $batch->header_row);

            if ($dataRows === null && $total > config('employee_import.max_rows')) {
                throw new ImportException('File terlalu besar (maksimal '.config('employee_import.max_rows').' baris data). Pecah menjadi beberapa file.');
            }

            $reader->setReadFilter(new class($lastRow) implements IReadFilter {
                public function __construct(private int $lastRow) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->lastRow;
                }
            });

            $spreadsheet = $reader->load($path);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
            $spreadsheet->disconnectWorksheets();
        } catch (ImportException $e) {
            throw $e;
        } catch (Throwable) {
            throw new ImportException('File tidak dapat dibaca. Pastikan file Excel/CSV tidak rusak dan tidak diproteksi password.');
        }

        $headerCells = $rows[$batch->header_row - 1] ?? [];
        $headers = [];
        foreach ($headerCells as $index => $cell) {
            $headers[$index] = trim((string) $cell);
        }

        if (count(array_filter($headers, fn ($h) => $h !== '')) === 0) {
            throw new ImportException("Baris header (baris {$batch->header_row}) kosong. Periksa nomor baris header atau isi file.");
        }

        return [
            'headers' => $headers,
            'rows' => array_slice($rows, $batch->header_row, $dataRows),
            'total' => $total,
        ];
    }

    /** Opsi untuk dropdown mapping: indeks => "A — NIP". */
    public function headerOptions(array $headers): array
    {
        $options = [];
        foreach ($headers as $index => $header) {
            if ($header !== '') {
                $options[$index] = Coordinate::stringFromColumnIndex($index + 1).' — '.$header;
            }
        }

        return $options;
    }

    /**
     * Tebakan awal mapping berdasarkan kecocokan persis nama header.
     * Nama kolom database sendiri (mis. full_name -> fullname) otomatis dianggap alias.
     */
    public function suggestMapping(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $index => $header) {
            $normalized[$index] = preg_replace('/[^a-z0-9]/', '', Str::lower($header));
        }

        $mapping = [];
        $used = [];
        foreach (config('employee_import.fields') as $key => $field) {
            $mapping[$key] = null;
            $aliases = array_merge($field['aliases'], [preg_replace('/[^a-z0-9]/', '', Str::lower($key))]);

            foreach ($normalized as $index => $name) {
                if ($name !== '' && ! in_array($index, $used, true) && in_array($name, $aliases, true)) {
                    $mapping[$key] = $index;
                    $used[] = $index;
                    break;
                }
            }
        }

        return $mapping;
    }

    /**
     * @return array<int, array{row_number:int, cells: array<string, array{value:string, ok:bool}>}>
     */
    public function previewRows(ImportBatch $batch, array $rows, array $mapping): array
    {
        $result = [];
        foreach ($rows as $i => $row) {
            $cells = [];
            foreach (config('employee_import.fields') as $key => $field) {
                $column = $mapping[$key] ?? null;
                if ($column === null) {
                    continue;
                }
                $cells[$key] = $this->previewCell($field['type'], $row[$column] ?? null);
            }
            $result[] = ['row_number' => $batch->header_row + 1 + $i, 'cells' => $cells];
        }

        return $result;
    }

    public function previewCell(string $type, mixed $raw): array
    {
        if ($type === 'nip') {
            $nip = ExcelValue::normalizeNip($raw);

            return ['value' => $nip, 'ok' => ExcelValue::isValidNip($nip)];
        }

        $text = ExcelValue::text($raw);
        if ($type === 'date' && $text !== '') {
            $date = ExcelValue::parseDate($raw);

            return $date
                ? ['value' => date('d-m-Y', strtotime($date)), 'ok' => true]
                : ['value' => $text, 'ok' => false];
        }

        return ['value' => $text, 'ok' => true];
    }

    public function cancel(ImportBatch $batch): void
    {
        Storage::disk(self::DISK)->delete($batch->stored_path);
        $batch->stagingRows()->delete();
        $batch->update(['status' => ImportBatch::STATUS_CANCELLED]);
    }
}

