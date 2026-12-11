<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeChangeFlag;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use App\Models\OrganizationalUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportSyncService
{
    private const EMPLOYEE_FIELDS = [
        'nip', 'full_name', 'birth_place', 'birth_date', 'gender', 'cpns_tmt', 'pns_tmt',
        'rank_name', 'grade', 'rank_tmt', 'service_years', 'service_months',
        'organizational_unit_id', 'department_id', 'position_name', 'position_level',
        'employment_status', 'employment_type', 'retirement_date',
    ];

    public function __construct(private ImportValidationService $validator) {}

    /** Unit kerja dan jurusan di file yang belum ada di master (untuk halaman konfirmasi). */
    public function pendingMasters(ImportBatch $batch): array
    {
        $units = $this->lookup(OrganizationalUnit::all());
        $departments = $this->lookup(Department::all());
        $pending = ['units' => [], 'departments' => []];

        $batch->stagingRows()->where('result', '!=', 'error')->get(['normalized_data'])
            ->each(function ($row) use ($units, $departments, &$pending) {
                $data = $row->normalized_data ?? [];
                $unit = $data['unit_name'] ?? null;
                if ($unit !== null && ! isset($units[mb_strtolower($unit)])) {
                    $pending['units'][mb_strtolower($unit)] = $unit;
                }
                $department = $data['department_name'] ?? null;
                if ($department !== null && ! isset($departments[mb_strtolower($department)])) {
                    $pending['departments'][mb_strtolower($department)] = $department;
                }
            });

        return [
            'units' => array_values($pending['units']),
            'departments' => array_values($pending['departments']),
        ];
    }

    public function sync(ImportBatch $batch, array $createUnits = [], array $createDepartments = []): ImportBatch
    {
        @set_time_limit(300);

        $allowedUnits = array_map(fn ($n) => mb_strtolower(trim($n)), $createUnits);
        $allowedDepartments = array_map(fn ($n) => mb_strtolower(trim($n)), $createDepartments);
        $stats = ['flags' => 0];
        $createdUnits = [];
        $createdDepartments = [];

        DB::transaction(function () use ($batch, $allowedUnits, $allowedDepartments, &$stats, &$createdUnits, &$createdDepartments) {
            $locked = ImportBatch::lockForUpdate()->findOrFail($batch->id);
            if ($locked->status !== ImportBatch::STATUS_VALIDATED) {
                throw new ImportException('Impor ini sudah disinkronkan atau berubah. Muat ulang halaman.');
            }

            $unitIds = $this->lookup(OrganizationalUnit::all());
            $departmentIds = $this->lookup(Department::all());

            // 1. Buat unit kerja dan jurusan baru yang Anda setujui.
            $rows = $locked->stagingRows()->where('result', '!=', 'error')
                ->orderBy('row_number')->get(['id', 'normalized_data']);

            foreach ($rows as $row) {
                $data = $row->normalized_data ?? [];

                $unitName = $data['unit_name'] ?? null;
                $unitKey = $unitName !== null ? mb_strtolower($unitName) : null;
                if ($unitKey !== null && ! isset($unitIds[$unitKey]) && in_array($unitKey, $allowedUnits, true)) {
                    $unitIds[$unitKey] = OrganizationalUnit::firstOrCreate(['name' => $unitName])->id;
                    $createdUnits[] = $unitName;
                }

                $departmentName = $data['department_name'] ?? null;
                $departmentKey = $departmentName !== null ? mb_strtolower($departmentName) : null;
                if ($departmentKey !== null && ! isset($departmentIds[$departmentKey]) && in_array($departmentKey, $allowedDepartments, true)) {
                    $departmentIds[$departmentKey] = Department::firstOrCreate(
                        ['name' => $departmentName],
                        ['organizational_unit_id' => $unitKey !== null ? ($unitIds[$unitKey] ?? null) : null]
                    )->id;
                    $createdDepartments[] = $departmentName;
                }
            }

            // 2. Proses pegawai per kelompok 200 baris (baru, berubah, dan sama).
            $locked->stagingRows()
                ->where('result', '!=', 'error')
                ->chunkById(200, function ($chunk) use ($locked, $unitIds, $departmentIds, &$stats) {
                    $existing = Employee::with(['organizationalUnit', 'department'])
                        ->whereIn('nip', $chunk->pluck('nip')->filter()->all())
                        ->get()
                        ->keyBy('nip');

                    foreach ($chunk as $row) {
                        $this->processRow($row, $existing, $unitIds, $departmentIds, $locked, $stats);
                    }
                });

            // 3. Perbarui ringkasan batch.
            $counts = $locked->stagingRows()
                ->selectRaw('result, count(*) as total')->groupBy('result')->pluck('total', 'result');

            $locked->update([
                'status' => ImportBatch::STATUS_SYNCED,
                'new_rows' => (int) ($counts['baru'] ?? 0),
                'changed_rows' => (int) ($counts['berubah'] ?? 0),
                'unchanged_rows' => (int) ($counts['sama'] ?? 0),
                'error_rows' => (int) ($counts['error'] ?? 0),
                'synced_at' => now(),
                'summary' => [
                    'units_created' => $createdUnits,
                    'departments_created' => $createdDepartments,
                    'flags_created' => $stats['flags'],
                    'skipped_errors' => (int) ($counts['error'] ?? 0),
                ],
            ]);
        });

        // File Excel berisi data pribadi: hapus setelah transaksi berhasil.
        Storage::disk('local')->delete($batch->stored_path);

        return $batch->fresh();
    }

    private function processRow(ImportStagingRow $row, $existing, array $unitIds, array $departmentIds, ImportBatch $batch, array &$stats): void
    {
        $data = $row->normalized_data ?? [];

        // Id unit/jurusan diselesaikan ulang karena master mungkin baru dibuat.
        if (($data['unit_name'] ?? null) !== null) {
            $data['organizational_unit_id'] = $unitIds[mb_strtolower($data['unit_name'])] ?? null;
        }
        if (($data['department_name'] ?? null) !== null) {
            $data['department_id'] = $departmentIds[mb_strtolower($data['department_name'])] ?? null;
        }

        $employee = $existing->get($row->nip);
        $changes = null;

        if (! $employee) {
            $employee = $this->createEmployee($data, $batch);
            $result = 'baru';
        } else {
            $diff = $this->validator->diff($employee, $data);

            // Unit/jurusan yang tidak dibuat (tidak dicentang) tidak bisa diterapkan.
            if (($data['organizational_unit_id'] ?? null) === null) {
                unset($diff['unit_name']);
            }
            if (($data['department_id'] ?? null) === null) {
                unset($diff['department_name']);
            }

            if (! $diff) {
                $result = 'sama';
            } else {
                $attributes = [];
                foreach ($diff as $field => $change) {
                    if ($field === 'unit_name') {
                        $attributes['organizational_unit_id'] = $data['organizational_unit_id'];
                    } elseif ($field === 'department_name') {
                        $attributes['department_id'] = $data['department_id'];
                    } else {
                        $attributes[$field] = $change['new'];
                    }
                }
                $employee->update($attributes + ['last_import_batch_id' => $batch->id]);

                // Perubahan yang memengaruhi perhitungan ditandai; riwayat tidak ditimpa.
                foreach (array_intersect(array_keys($diff), config('employee_import.calculation_fields')) as $field) {
                    EmployeeChangeFlag::create([
                        'employee_id' => $employee->id,
                        'import_batch_id' => $batch->id,
                        'field_name' => $field,
                        'old_value' => $diff[$field]['old'] !== null ? (string) $diff[$field]['old'] : null,
                        'new_value' => (string) $diff[$field]['new'],
                        'affects_calculation' => true,
                        'status' => 'menunggu',
                    ]);
                    $stats['flags']++;
                }

                $changes = $diff;
                $result = 'berubah';
            }
        }

        // Riwayat jabatan dan pendidikan: hanya menambah, tidak pernah menghapus/menimpa riwayat lama.
        $this->syncPositionHistory($employee, $data);
        $this->syncEducation($employee, $data);

        $row->update(['employee_id' => $employee->id, 'result' => $result, 'changes' => $changes]);
    }

    private function createEmployee(array $data, ImportBatch $batch): Employee
    {
        $attributes = array_intersect_key($data, array_flip(self::EMPLOYEE_FIELDS));
        $attributes['employment_status'] ??= Employee::STATUS_ACTIVE;
        $attributes['source'] = 'import';
        $attributes['last_import_batch_id'] = $batch->id;

        $employee = Employee::create($attributes);

        if (filled($employee->grade) && $employee->rank_tmt) {
            $employee->rankHistories()->create([
                'rank_name' => $employee->rank_name,
                'grade' => $employee->grade,
                'effective_tmt' => $employee->rank_tmt,
                'origin' => 'impor',
            ]);
        }

        return $employee;
    }

    private function syncPositionHistory(Employee $employee, array $data): void
    {
        $name = $data['position_name'] ?? null;
        $tmt = $data['position_tmt'] ?? null;
        if ($name === null || $tmt === null) {
            return;
        }

        EmployeePositionHistory::firstOrCreate(
            ['employee_id' => $employee->id, 'effective_tmt' => $tmt],
            ['position_name' => $name, 'position_level' => $data['position_level'] ?? null, 'origin' => 'impor']
        );
    }

    private function syncEducation(Employee $employee, array $data): void
    {
        $level = $data['education_level'] ?? null;
        if ($level === null) {
            return;
        }

        $education = EmployeeEducation::firstOrNew([
            'employee_id' => $employee->id,
            'level' => $level,
            'graduation_year' => $data['graduation_year'] ?? null,
        ]);

        if (! $education->exists) {
            $education->origin = 'impor';
        }
        if (($data['study_program'] ?? null) !== null) {
            $education->study_program = $data['study_program'];
        }
        $education->save();
    }

    private function lookup($models): array
    {
        return $models->mapWithKeys(fn ($m) => [mb_strtolower(trim($m->name)) => $m->id])->all();
    }
}
