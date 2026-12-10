<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use App\Models\OrganizationalUnit;
use App\Support\ExcelValue;
use Illuminate\Support\Facades\DB;

class ImportValidationService
{
    /** Kunci data impor yang bukan kolom tabel employees (tidak ikut dibandingkan/diperbarui). */
    private const NON_EMPLOYEE_KEYS = [
        'nip', 'organizational_unit_id', 'department_id',
        'education_level', 'study_program', 'graduation_year', 'position_tmt',
    ];

    public function __construct(private EmployeeImportService $reader) {}

    public function validate(ImportBatch $batch): ImportBatch
    {
        $mapping = $batch->column_mapping ?? [];
        if (! isset($mapping['nip'], $mapping['full_name'])) {
            throw new ImportException('Mapping NIP dan nama belum disimpan.');
        }

        $sheet = $this->reader->readSheet($batch, null);
        $fields = config('employee_import.fields');
        $units = $this->lookup(OrganizationalUnit::all());
        $departments = $this->lookup(Department::all());

        // 1. Urai setiap baris yang tidak kosong.
        $parsed = [];
        foreach ($sheet['rows'] as $i => $raw) {
            if ($this->isEmptyRow($raw, $mapping)) {
                continue;
            }
            $row = $this->parseRow($raw, $mapping, $fields, $units, $departments);
            $row['row_number'] = $batch->header_row + 1 + $i;
            $parsed[] = $row;
        }

        // 2. NIP ganda di dalam file: semua barisnya ditandai.
        $byNip = [];
        foreach ($parsed as $index => $row) {
            $nip = $row['data']['nip'] ?? '';
            if ($nip !== '') {
                $byNip[$nip][] = $index;
            }
        }
        foreach ($byNip as $indexes) {
            if (count($indexes) > 1) {
                $list = implode(', ', array_map(fn ($i) => $parsed[$i]['row_number'], $indexes));
                foreach ($indexes as $index) {
                    $parsed[$index]['errors'][] = "NIP ganda di baris {$list}.";
                }
            }
        }

        // 3. Cocokkan dengan pegawai yang sudah ada.
        $existing = $this->existingEmployees($parsed);

        $counts = ['baru' => 0, 'berubah' => 0, 'sama' => 0, 'error' => 0];
        $records = [];
        $now = now();

        foreach ($parsed as $row) {
            $employee = null;
            $changes = [];

            if ($row['errors']) {
                $result = 'error';
            } else {
                $employee = $existing[$row['data']['nip']] ?? null;
                if (! $employee) {
                    $result = 'baru';
                } else {
                    $changes = $this->diff($employee, $row['data']);
                    $result = $changes ? 'berubah' : 'sama';
                }
            }
            $counts[$result]++;

            $nip = $row['data']['nip'] ?? '';
            $records[] = [
                'import_batch_id' => $batch->id,
                'row_number' => $row['row_number'],
                'raw_data' => json_encode($row['raw'], JSON_UNESCAPED_UNICODE),
                'normalized_data' => json_encode($row['data'], JSON_UNESCAPED_UNICODE),
                'nip' => ($nip !== '' && strlen($nip) <= 18) ? $nip : null,
                'employee_id' => $employee?->id,
                'result' => $result,
                'errors' => $row['errors'] ? json_encode($row['errors'], JSON_UNESCAPED_UNICODE) : null,
                'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
                'warnings' => $row['warnings'] ? json_encode($row['warnings'], JSON_UNESCAPED_UNICODE) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($batch, $records, $counts, $parsed) {
            $batch->stagingRows()->delete();
            foreach (array_chunk($records, 200) as $chunk) {
                ImportStagingRow::insert($chunk);
            }
            $batch->update([
                'status' => ImportBatch::STATUS_VALIDATED,
                'total_rows' => count($parsed),
                'new_rows' => $counts['baru'],
                'changed_rows' => $counts['berubah'],
                'unchanged_rows' => $counts['sama'],
                'error_rows' => $counts['error'],
            ]);
        });

        return $batch->fresh();
    }

    private function lookup($models): array
    {
        return $models->mapWithKeys(fn ($m) => [mb_strtolower(trim($m->name)) => $m->id])->all();
    }

    private function isEmptyRow(array $raw, array $mapping): bool
    {
        foreach ($mapping as $column) {
            if ($column !== null && trim((string) ($raw[$column] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseRow(array $raw, array $mapping, array $fields, array $units, array $departments): array
    {
        $data = [];
        $rawOut = [];
        $errors = [];
        $warnings = [];

        foreach ($fields as $key => $field) {
            $column = $mapping[$key] ?? null;
            if ($column === null) {
                continue;
            }

            $cell = $raw[$column] ?? null;
            $text = ExcelValue::text($cell);
            $label = $field['label'];
            $rawOut[$key] = $text;

            switch ($field['type']) {
                case 'nip':
                    $nip = ExcelValue::normalizeNip($cell);
                    $data[$key] = $nip;
                    if ($nip === '') {
                        $errors[] = 'NIP kosong.';
                    } elseif (! ExcelValue::isValidNip($nip)) {
                        $errors[] = "NIP harus 18 digit angka (terbaca: {$nip}).";
                    }
                    break;

                case 'date':
                    if ($text === '') {
                        $data[$key] = null;
                        break;
                    }
                    $date = ExcelValue::parseDate($cell);
                    $data[$key] = $date;
                    if ($date === null) {
                        $errors[] = "{$label}: tanggal tidak terbaca ('{$text}').";
                    }
                    break;

                case 'int':
                    if ($text === '') {
                        $data[$key] = null;
                        break;
                    }
                    $min = $field['min'] ?? 0;
                    $max = $field['max'] ?? 60;
                    if (is_numeric($cell) && (float) $cell == floor((float) $cell) && $cell >= $min && $cell <= $max) {
                        $data[$key] = (int) $cell;
                    } else {
                        $data[$key] = null;
                        $errors[] = "{$label}: harus angka bulat {$min} sampai {$max} (terbaca: '{$text}').";
                    }
                    break;

                default:
                    $data[$key] = $text === '' ? null : $text;
            }
        }

        if (array_key_exists('full_name', $data) && $data['full_name'] === null) {
            $errors[] = 'Nama kosong.';
        }

        // Status aktif/pensiun dicocokkan ke daftar yang dikenal.
        if (($data['employment_status'] ?? null) !== null) {
            $status = $this->matchStatus($data['employment_status']);
            if ($status === null) {
                $warnings[] = "Status '{$data['employment_status']}' tidak dikenal; kolom status diabaikan.";
            }
            $data['employment_status'] = $status;
        }

        // Jenis kelamin: L / P.
        if (($data['gender'] ?? null) !== null) {
            $gender = $this->matchGender($data['gender']);
            if ($gender === null) {
                $warnings[] = "Jenis kelamin '{$data['gender']}' tidak dikenal (gunakan L atau P); diabaikan.";
            }
            $data['gender'] = $gender;
        }

        // Jenis pegawai: PNS / PPPK.
        if (($data['employment_type'] ?? null) !== null) {
            $type = mb_strtoupper(trim($data['employment_type']));
            if (! in_array($type, config('employee_import.employment_types'), true)) {
                $warnings[] = "Jenis pegawai '{$data['employment_type']}' tidak dikenal (PNS/PPPK); diabaikan.";
                $type = null;
            }
            $data['employment_type'] = $type;
        }

        // Pendidikan: jenjang harus dikenal; tanpa jenjang yang valid, data pendidikan dilewati.
        if (array_key_exists('education_level', $data)) {
            $hasOtherEducation = ($data['study_program'] ?? null) !== null || ($data['graduation_year'] ?? null) !== null;

            if ($data['education_level'] !== null) {
                $level = $this->matchEducationLevel($data['education_level']);
                if ($level === null) {
                    $warnings[] = "Jenjang pendidikan '{$data['education_level']}' tidak dikenal; data pendidikan dilewati.";
                }
                $data['education_level'] = $level;
            } elseif ($hasOtherEducation) {
                $warnings[] = 'Program studi/tahun lulus terisi tanpa jenjang pendidikan; data pendidikan dilewati.';
            }
        }

        // Unit kerja dan jurusan dicocokkan ke master (huruf besar/kecil diabaikan).
        foreach ([
            ['unit_name', 'organizational_unit_id', $units, 'Unit kerja'],
            ['department_name', 'department_id', $departments, 'Jurusan'],
        ] as [$nameKey, $idKey, $lookup, $label]) {
            if (! array_key_exists($nameKey, $data)) {
                continue;
            }
            if ($data[$nameKey] === null) {
                $data[$idKey] = null;
                continue;
            }
            $id = $lookup[mb_strtolower($data[$nameKey])] ?? null;
            $data[$idKey] = $id;
            if ($id === null) {
                $warnings[] = "{$label} '{$data[$nameKey]}' belum ada di master.";
            }
        }

        // Pensiun / akhir kontrak: tahun + bulan digabung menjadi tanggal 1 bulan tersebut.
        if (array_key_exists('retirement_year', $data) || array_key_exists('retirement_month', $data)) {
            $year = $data['retirement_year'] ?? null;
            $month = $data['retirement_month'] ?? null;

            if ($year !== null && $month !== null) {
                if (($data['retirement_date'] ?? null) === null) {
                    $data['retirement_date'] = sprintf('%04d-%02d-01', $year, $month);
                }
            } elseif ($year !== null || $month !== null) {
                $errors[] = 'Tahun dan bulan pensiun/akhir kontrak harus diisi berpasangan.';
            }
            unset($data['retirement_year'], $data['retirement_month']);
        }

        // Pemeriksaan antar kolom.
        if (($data['pns_tmt'] ?? null) && ($data['cpns_tmt'] ?? null) && $data['pns_tmt'] < $data['cpns_tmt']) {
            $errors[] = 'TMT PNS lebih awal dari TMT CPNS.';
        }
        if (($data['birth_date'] ?? null) && $data['birth_date'] > now()->toDateString()) {
            $errors[] = 'Tanggal lahir melebihi hari ini.';
        }

        foreach (['pns_tmt' => 'TMT PNS', 'grade' => 'Golongan ruang'] as $key => $label) {
            if ($key === 'pns_tmt' && ($data['employment_type'] ?? null) === 'PPPK') {
                continue; // PPPK tidak memiliki TMT PNS.
            }
            if (array_key_exists($key, $data) && $data[$key] === null) {
                $warnings[] = "{$label} kosong.";
            }
        }
        if (($data['grade'] ?? null) !== null && array_key_exists('rank_tmt', $data) && $data['rank_tmt'] === null) {
            $warnings[] = 'TMT pangkat kosong: riwayat pangkat awal tidak bisa dibuat.';
        }

        return ['data' => $data, 'raw' => $rawOut, 'errors' => $errors, 'warnings' => $warnings];
    }

    private function matchStatus(string $value): ?string
    {
        $value = mb_strtolower(trim($value));
        foreach (Employee::STATUSES as $key => $label) {
            if ($value === $key || $value === mb_strtolower($label)) {
                return $key;
            }
        }

        return null;
    }

    private function matchGender(string $value): ?string
    {
        $v = mb_strtoupper(trim($value));

        return match (true) {
            in_array($v, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'M', 'MALE'], true) => 'L',
            in_array($v, ['P', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE'], true) => 'P',
            default => null,
        };
    }

    private function matchEducationLevel(string $value): ?string
    {
        // D-III / D.III / DIII -> D3, S-1 -> S1, dan seterusnya.
        $v = mb_strtoupper(preg_replace('/[\s.\-]/', '', $value));
        $v = strtr($v, ['DIII' => 'D3', 'DIV' => 'D4', 'DII' => 'D2', 'DI' => 'D1']);

        return in_array($v, config('employee_import.education_levels'), true) ? $v : null;
    }

    private function existingEmployees(array $parsed): array
    {
        $nips = [];
        foreach ($parsed as $row) {
            if (! $row['errors'] && ($row['data']['nip'] ?? '') !== '') {
                $nips[] = $row['data']['nip'];
            }
        }

        $found = [];
        foreach (array_chunk(array_unique($nips), 500) as $chunk) {
            Employee::with(['organizationalUnit', 'department'])
                ->whereIn('nip', $chunk)
                ->get()
                ->each(function ($employee) use (&$found) {
                    $found[$employee->nip] = $employee;
                });
        }

        return $found;
    }

    /** Hanya nilai yang terisi di Excel yang dibandingkan; sel kosong tidak menghapus data lama. */
    public function diff(Employee $employee, array $data): array
    {
        $changes = [];

        foreach ($data as $field => $new) {
            if ($new === null || in_array($field, self::NON_EMPLOYEE_KEYS, true)) {
                continue;
            }

            if ($field === 'unit_name') {
                $id = $data['organizational_unit_id'] ?? null;
                if ($id === null || (int) $id !== (int) $employee->organizational_unit_id) {
                    $changes['unit_name'] = ['old' => $employee->organizationalUnit?->name, 'new' => $new];
                }
                continue;
            }
            if ($field === 'department_name') {
                $id = $data['department_id'] ?? null;
                if ($id === null || (int) $id !== (int) $employee->department_id) {
                    $changes['department_name'] = ['old' => $employee->department?->name, 'new' => $new];
                }
                continue;
            }

            $old = $employee->{$field};
            if ($old instanceof \DateTimeInterface) {
                $old = $old->format('Y-m-d');
            }

            $same = is_int($new) ? ($old !== null && (int) $old === $new) : ($old === $new);
            if (! $same) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }
}

