<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeChangeFlag;
use App\Models\EmployeeRankHistory;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use App\Models\OrganizationalUnit;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\UsesTempStorage;
use Tests\TestCase;

class EmployeeImportSyncTest extends TestCase
{
    use RefreshDatabase, UsesTempStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function xlsx(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach (array_values($rows) as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                if (is_string($value) && $value !== '') {
                    $sheet->setCellValueExplicit([$c + 1, $r + 1], $value, DataType::TYPE_STRING);
                }
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'pegawai.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function nip(int $i): string
    {
        return sprintf('1990%014d', $i);
    }

    private function line(string $nip, string $name, string $pns = '01-03-2018', string $grade = 'III/a',
        string $rankTmt = '01-03-2018', string $unit = '', string $status = 'Aktif', string $dept = ''): array
    {
        return [$nip, $name, $pns, $grade, $rankTmt, $unit, $status, $dept];
    }

    private function prepare(array $lines): ImportBatch
    {
        $rows = array_merge([['NIP', 'Nama', 'TMT PNS', 'Golongan', 'TMT Pangkat', 'Unit Kerja', 'Status', 'Jurusan']], $lines);
        $this->post('/impor-pegawai', ['file' => $this->xlsx($rows)]);

        $batch = ImportBatch::latest('id')->firstOrFail();
        $batch->update(['column_mapping' => [
            'nip' => 0, 'full_name' => 1, 'pns_tmt' => 2, 'grade' => 3, 'rank_tmt' => 4,
            'unit_name' => 5, 'employment_status' => 6, 'department_name' => 7,
        ]]);

        return $batch;
    }

    private function validated(array $lines): ImportBatch
    {
        $batch = $this->prepare($lines);
        $this->post(route('imports.validate', $batch))->assertRedirect(route('imports.report', $batch));

        return $batch->fresh();
    }

    private function runSync(ImportBatch $batch, array $extra = [])
    {
        return $this->post(route('imports.sync', $batch), ['confirm' => 1] + $extra);
    }

    private function existing(int $i, array $override = []): Employee
    {
        return Employee::factory()->create($override + [
            'nip' => $this->nip($i), 'full_name' => 'Pegawai Lama', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01', 'employment_status' => 'aktif',
        ]);
    }

    public function test_guest_cannot_sync(): void
    {
        Auth::logout();

        $this->post('/impor-pegawai/1/sinkronisasi', ['confirm' => 1])->assertRedirect('/login');
    }

    public function test_sync_requires_validated_batch(): void
    {
        $batch = $this->prepare([$this->line($this->nip(1), 'Pegawai A')]);

        $this->runSync($batch)->assertRedirect(route('imports.preview', $batch));
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_sync_requires_confirmation_checkbox(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A')]);

        $this->post(route('imports.sync', $batch))->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('employees', 0);
        $this->assertSame('tervalidasi', $batch->fresh()->status);
    }

    public function test_new_employees_are_created_with_initial_rank_history(): void
    {
        $batch = $this->validated([
            $this->line($this->nip(1), 'Pegawai A'),
            $this->line($this->nip(2), 'Pegawai B'),
        ]);

        $this->runSync($batch)->assertRedirect(route('imports.result', $batch));

        $employee = Employee::where('nip', $this->nip(1))->firstOrFail();
        $this->assertSame('Pegawai A', $employee->full_name);
        $this->assertSame('import', $employee->source);
        $this->assertSame($batch->id, (int) $employee->last_import_batch_id);
        $this->assertSame('2018-03-01', $employee->pns_tmt->toDateString());
        $this->assertSame('III/a', $employee->grade);
        $this->assertSame('aktif', $employee->employment_status);
        $this->assertCount(1, $employee->rankHistories);
        $this->assertSame('impor', $employee->rankHistories->first()->origin);

        $batch->refresh();
        $this->assertSame('tersinkron', $batch->status);
        $this->assertSame(2, $batch->new_rows);
        $this->assertNotNull($batch->synced_at);
    }

    public function test_error_rows_are_skipped(): void
    {
        $batch = $this->validated([
            $this->line($this->nip(1), 'Pegawai Valid'),
            $this->line('123', 'Pegawai Rusak'),
        ]);

        $this->runSync($batch);

        $this->assertDatabaseCount('employees', 1);
        $this->assertDatabaseMissing('employees', ['full_name' => 'Pegawai Rusak']);
        $this->assertSame(1, $batch->fresh()->summary['skipped_errors']);
    }

    public function test_existing_employee_is_updated_and_unmapped_fields_are_kept(): void
    {
        $employee = $this->existing(1, ['position_name' => 'Dosen']);

        $batch = $this->validated([$this->line($this->nip(1), 'Nama Baru')]);
        $this->runSync($batch);

        $employee->refresh();
        $this->assertSame('Nama Baru', $employee->full_name);
        $this->assertSame('Dosen', $employee->position_name);
        $this->assertSame($batch->id, (int) $employee->last_import_batch_id);
        $this->assertSame(0, EmployeeChangeFlag::count());
    }

    public function test_calculation_change_is_flagged_and_rank_history_is_untouched(): void
    {
        $employee = $this->existing(1);
        EmployeeRankHistory::factory()->create([
            'employee_id' => $employee->id, 'grade' => 'III/a', 'effective_tmt' => '2018-03-01',
        ]);

        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai Lama', '01-03-2018', 'III/b')]);
        $this->runSync($batch);

        $this->assertSame('III/b', $employee->fresh()->grade);

        $flag = EmployeeChangeFlag::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('grade', $flag->field_name);
        $this->assertSame('III/a', $flag->old_value);
        $this->assertSame('III/b', $flag->new_value);
        $this->assertSame('menunggu', $flag->status);
        $this->assertTrue($flag->affects_calculation);

        $histories = $employee->rankHistories()->get();
        $this->assertCount(1, $histories);
        $this->assertSame('III/a', $histories->first()->grade);
    }

    public function test_employees_missing_from_file_are_left_alone(): void
    {
        $other = $this->existing(9, ['full_name' => 'Tidak Ada di Excel', 'grade' => 'III/c']);

        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A')]);
        $this->runSync($batch);

        $this->assertDatabaseCount('employees', 2);
        $this->assertSame('III/c', $other->fresh()->grade);
        $this->assertSame('Tidak Ada di Excel', $other->fresh()->full_name);
    }

    public function test_empty_excel_cells_do_not_erase_data_on_sync(): void
    {
        $employee = $this->existing(1);

        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai Lama', '01-03-2018', '', '')]);
        $this->runSync($batch);

        $this->assertSame('III/a', $employee->fresh()->grade);
        $this->assertSame('2018-03-01', $employee->fresh()->rank_tmt->toDateString());
    }

    public function test_importing_same_file_twice_creates_no_duplicates(): void
    {
        $lines = [
            $this->line($this->nip(1), 'Pegawai A'),
            $this->line($this->nip(2), 'Pegawai B'),
            $this->line($this->nip(3), 'Pegawai C'),
        ];

        $first = $this->validated($lines);
        $this->runSync($first);

        $second = $this->validated($lines);
        $first->update(['file_hash' => $second->file_hash]); // anggap file yang persis sama
        $this->get(route('imports.report', $second))->assertSee('identik');
        $this->runSync($second);

        $second->refresh();
        $this->assertSame(0, $second->new_rows);
        $this->assertSame(3, $second->unchanged_rows);
        $this->assertSame(3, Employee::count());
        $this->assertSame(3, EmployeeRankHistory::count());
        $this->assertSame(0, EmployeeChangeFlag::count());
    }

    public function test_employee_added_after_validation_is_not_duplicated(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Nama Excel')]);

        $this->existing(1, ['full_name' => 'Dibuat Manual']);
        $this->runSync($batch);

        $this->assertSame(1, Employee::count());
        $this->assertSame('Nama Excel', Employee::first()->full_name);
        $this->assertSame('berubah', ImportStagingRow::where('import_batch_id', $batch->id)->where('row_number', 2)->first()->result);
    }

    public function test_new_unit_is_created_when_approved(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A', unit: 'Unit Baru')]);

        $this->runSync($batch, ['create_units' => ['Unit Baru']]);

        $unit = OrganizationalUnit::where('name', 'Unit Baru')->firstOrFail();
        $this->assertSame($unit->id, Employee::first()->organizational_unit_id);
        $this->assertContains('Unit Baru', $batch->fresh()->summary['units_created']);
    }

    public function test_new_unit_is_not_created_when_not_approved(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A', unit: 'Unit Baru')]);

        $this->runSync($batch);

        $this->assertSame(0, OrganizationalUnit::count());
        $this->assertNull(Employee::first()->organizational_unit_id);
        $this->assertSame(1, Employee::count());
    }

    public function test_new_department_is_linked_to_its_unit(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A', unit: 'Unit Baru', dept: 'Jurusan Baru')]);

        $this->runSync($batch, ['create_units' => ['Unit Baru'], 'create_departments' => ['Jurusan Baru']]);

        $unit = OrganizationalUnit::where('name', 'Unit Baru')->firstOrFail();
        $department = Department::where('name', 'Jurusan Baru')->firstOrFail();
        $this->assertSame($unit->id, $department->organizational_unit_id);
        $this->assertSame($department->id, Employee::first()->department_id);
    }

    public function test_existing_unit_is_reused_not_duplicated(): void
    {
        $alpha = OrganizationalUnit::factory()->create(['name' => 'Unit Alpha']);

        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A', unit: 'unit alpha')]);
        $this->runSync($batch, ['create_units' => ['unit alpha']]);

        $this->assertSame(1, OrganizationalUnit::count());
        $this->assertSame($alpha->id, Employee::first()->organizational_unit_id);
    }

    public function test_unit_change_of_existing_employee_is_applied(): void
    {
        $alpha = OrganizationalUnit::factory()->create(['name' => 'Unit Alpha']);
        $employee = $this->existing(1);

        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai Lama', unit: 'Unit Alpha')]);
        $this->runSync($batch);

        $this->assertSame($alpha->id, $employee->fresh()->organizational_unit_id);
    }

    public function test_second_submit_is_rejected(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A')]);
        $this->runSync($batch);

        $this->runSync($batch)->assertRedirect(route('imports.index'));
        $this->assertSame(1, Employee::count());
    }

    public function test_excel_file_is_deleted_but_audit_rows_are_kept(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A')]);
        $path = $batch->stored_path;
        $this->assertTrue(Storage::disk('local')->exists($path));

        $this->runSync($batch);

        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertGreaterThan(0, ImportStagingRow::where('import_batch_id', $batch->id)->count());
    }

    public function test_confirm_and_result_pages_render(): void
    {
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai A', unit: 'Unit Baru')]);

        $this->get(route('imports.confirm', $batch))
            ->assertOk()
            ->assertSee('Unit Baru')
            ->assertSee('create_units[]', false);

        $this->runSync($batch, ['create_units' => ['Unit Baru']]);

        $this->get(route('imports.result', $batch))->assertOk()->assertSee('Pegawai baru');
    }

    public function test_flags_can_be_listed_and_reviewed(): void
    {
        $this->existing(1);
        $batch = $this->validated([$this->line($this->nip(1), 'Pegawai Lama', '01-03-2018', 'III/b')]);
        $this->runSync($batch);
        $flag = EmployeeChangeFlag::firstOrFail();

        $this->get(route('flags.index'))->assertOk()->assertSee('Pegawai Lama')->assertSee('Golongan ruang');

        $this->post(route('flags.review', $flag))->assertRedirect();
        $this->assertSame('ditinjau', $flag->fresh()->status);
        $this->assertNotNull($flag->fresh()->resolved_at);

        $this->get(route('flags.index'))->assertDontSee('Pegawai Lama');
    }
}
