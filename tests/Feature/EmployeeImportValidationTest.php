<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\UsesTempStorage;
use Tests\TestCase;
use Illuminate\Support\Facades\Auth;


class EmployeeImportValidationTest extends TestCase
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
        string $rankTmt = '01-03-2018', string $unit = '', string $status = 'Aktif'): array
    {
        return [$nip, $name, $pns, $grade, $rankTmt, $unit, $status];
    }

    private function prepare(array $lines): ImportBatch
    {
        $rows = array_merge([['NIP', 'Nama', 'TMT PNS', 'Golongan', 'TMT Pangkat', 'Unit Kerja', 'Status']], $lines);
        $this->post('/impor-pegawai', ['file' => $this->xlsx($rows)]);

        $batch = ImportBatch::firstOrFail();
        $batch->update(['column_mapping' => [
            'nip' => 0, 'full_name' => 1, 'pns_tmt' => 2, 'grade' => 3,
            'rank_tmt' => 4, 'unit_name' => 5, 'employment_status' => 6,
        ]]);

        return $batch;
    }

    private function runValidation(ImportBatch $batch): ImportBatch
    {
        $this->post(route('imports.validate', $batch))->assertRedirect(route('imports.report', $batch));

        return $batch->fresh();
    }

    private function staging(ImportBatch $batch, int $rowNumber): ImportStagingRow
    {
        return ImportStagingRow::where('import_batch_id', $batch->id)
            ->where('row_number', $rowNumber)->firstOrFail();
    }

    public function test_guest_cannot_validate(): void
    {
        Auth::logout();

        $this->post('/impor-pegawai/1/validasi')->assertRedirect('/login');
    }

    public function test_new_rows_are_classified_as_new(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A'),
            $this->line($this->nip(2), 'Pegawai B'),
            $this->line($this->nip(3), 'Pegawai C'),
        ]));

        $this->assertSame('tervalidasi', $batch->status);
        $this->assertSame(3, $batch->total_rows);
        $this->assertSame(3, $batch->new_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertSame(3, ImportStagingRow::where('result', 'baru')->count());
    }

    public function test_identical_existing_employee_is_classified_as_same(): void
    {
        $employee = Employee::factory()->create([
            'nip' => $this->nip(1), 'full_name' => 'Pegawai A', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01', 'employment_status' => 'aktif',
        ]);

        $batch = $this->runValidation($this->prepare([$this->line($this->nip(1), 'Pegawai A')]));

        $row = $this->staging($batch, 2);
        $this->assertSame('sama', $row->result);
        $this->assertSame($employee->id, $row->employee_id);
        $this->assertSame(1, $batch->unchanged_rows);
    }

    public function test_changed_values_are_classified_as_changed(): void
    {
        Employee::factory()->create([
            'nip' => $this->nip(1), 'full_name' => 'Pegawai A', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01',
        ]);

        $batch = $this->runValidation($this->prepare([$this->line($this->nip(1), 'Pegawai A', '01-03-2018', 'III/b')]));

        $row = $this->staging($batch, 2);
        $this->assertSame('berubah', $row->result);
        $this->assertSame('III/a', $row->changes['grade']['old']);
        $this->assertSame('III/b', $row->changes['grade']['new']);
        $this->assertArrayNotHasKey('pns_tmt', $row->changes);
    }

    public function test_empty_excel_cells_do_not_erase_existing_data(): void
    {
        Employee::factory()->create([
            'nip' => $this->nip(1), 'full_name' => 'Pegawai A', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01',
        ]);

        $batch = $this->runValidation($this->prepare([$this->line($this->nip(1), 'Pegawai A', '01-03-2018', '', '')]));

        $this->assertSame('sama', $this->staging($batch, 2)->result);
    }

    public function test_invalid_rows_are_errors_with_messages(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai Valid'),
            $this->line('123', 'Nip Pendek'),
            $this->line('', 'Tanpa Nip'),
            $this->line($this->nip(4), ''),
        ]));

        $this->assertSame(1, $batch->new_rows);
        $this->assertSame(3, $batch->error_rows);
        $this->assertStringContainsString('18 digit', implode(' ', $this->staging($batch, 3)->errors));
        $this->assertStringContainsString('NIP kosong', implode(' ', $this->staging($batch, 4)->errors));
        $this->assertStringContainsString('Nama kosong', implode(' ', $this->staging($batch, 5)->errors));
    }

    public function test_duplicate_nip_in_file_marks_all_rows(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Kembar Satu'),
            $this->line($this->nip(1), 'Kembar Dua'),
            $this->line($this->nip(2), 'Unik'),
        ]));

        $this->assertSame('error', $this->staging($batch, 2)->result);
        $this->assertSame('error', $this->staging($batch, 3)->result);
        $this->assertSame('baru', $this->staging($batch, 4)->result);
        $this->assertStringContainsString('ganda', implode(' ', $this->staging($batch, 2)->errors));
    }

    public function test_unreadable_date_is_an_error(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A', 'bukan tanggal'),
        ]));

        $this->assertSame('error', $this->staging($batch, 2)->result);
        $this->assertStringContainsString('tanggal tidak terbaca', implode(' ', $this->staging($batch, 2)->errors));
    }

    public function test_blank_rows_are_skipped(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A'),
            ['', '', '', '', '', '', ''],
            $this->line($this->nip(2), 'Pegawai B'),
        ]));

        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(2, ImportStagingRow::count());
    }

    public function test_unknown_unit_is_a_warning_and_known_unit_is_resolved(): void
    {
        $unit = OrganizationalUnit::factory()->create(['name' => 'Unit Alpha']);

        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A', unit: 'Unit Tidak Ada'),
            $this->line($this->nip(2), 'Pegawai B', unit: 'unit alpha'),
        ]));

        $unknown = $this->staging($batch, 2);
        $this->assertSame('baru', $unknown->result);
        $this->assertStringContainsString('belum ada di master', implode(' ', $unknown->warnings));

        $known = $this->staging($batch, 3);
        $this->assertSame($unit->id, $known->normalized_data['organizational_unit_id']);
        $this->assertEmpty($known->warnings ?? []);
    }

    public function test_status_is_recognised_or_warned(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A', status: 'Pensiun'),
            $this->line($this->nip(2), 'Pegawai B', status: 'PPPK'),
        ]));

        $this->assertSame('pensiun', $this->staging($batch, 2)->normalized_data['employment_status']);

        $unknown = $this->staging($batch, 3);
        $this->assertSame('baru', $unknown->result);
        $this->assertNull($unknown->normalized_data['employment_status']);
        $this->assertStringContainsString('tidak dikenal', implode(' ', $unknown->warnings));
    }

    public function test_missing_tmt_gives_warnings_not_errors(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai A', '', 'III/a', ''),
        ]));

        $row = $this->staging($batch, 2);
        $this->assertSame('baru', $row->result);
        $this->assertStringContainsString('TMT PNS kosong', implode(' ', $row->warnings));
        $this->assertStringContainsString('TMT pangkat kosong', implode(' ', $row->warnings));
    }

    public function test_validation_can_be_repeated_without_duplicating_rows(): void
    {
        $batch = $this->prepare([$this->line($this->nip(1), 'A'), $this->line($this->nip(2), 'B')]);

        $this->runValidation($batch);
        $this->runValidation($batch);

        $this->assertSame(2, ImportStagingRow::count());
    }

    public function test_changing_mapping_resets_validation(): void
    {
        $batch = $this->runValidation($this->prepare([$this->line($this->nip(1), 'A')]));

        $this->post(route('imports.mapping.save', $batch), ['mapping' => ['nip' => 0, 'full_name' => 1]])
            ->assertRedirect(route('imports.preview', $batch));

        $batch->refresh();
        $this->assertSame('preview', $batch->status);
        $this->assertSame(0, $batch->new_rows);
        $this->assertSame(0, ImportStagingRow::count());
    }

    public function test_validation_never_modifies_employees(): void
    {
        $employee = Employee::factory()->create([
            'nip' => $this->nip(1), 'full_name' => 'Pegawai A', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01',
        ]);

        $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Nama Diubah', '01-03-2018', 'III/b'),
            $this->line($this->nip(2), 'Pegawai Baru'),
        ]));

        $this->assertDatabaseCount('employees', 1);
        $this->assertSame('III/a', $employee->fresh()->grade);
        $this->assertSame('Pegawai A', $employee->fresh()->full_name);
    }

    public function test_report_requires_validation_first(): void
    {
        $batch = $this->prepare([$this->line($this->nip(1), 'A')]);

        $this->get(route('imports.report', $batch))->assertRedirect(route('imports.preview', $batch));
    }

    public function test_report_shows_summary_filter_and_calculation_flag(): void
    {
        Employee::factory()->create([
            'nip' => $this->nip(2), 'full_name' => 'Pegawai Lama', 'pns_tmt' => '2018-03-01',
            'grade' => 'III/a', 'rank_tmt' => '2018-03-01',
        ]);

        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai Valid'),
            $this->line('123', 'Pegawai Rusak'),
            $this->line($this->nip(2), 'Pegawai Lama', '01-03-2018', 'III/b'),
        ]));

        $this->get(route('imports.report', $batch))
            ->assertOk()
            ->assertSee('Pegawai Valid')
            ->assertSee('Pegawai Rusak')
            ->assertSee('memengaruhi perhitungan');

        $this->get(route('imports.report', [$batch, 'result' => 'error']))
            ->assertSee('Pegawai Rusak')
            ->assertDontSee('Pegawai Valid');
    }

    public function test_error_report_can_be_downloaded_as_csv(): void
    {
        $batch = $this->runValidation($this->prepare([
            $this->line($this->nip(1), 'Pegawai Valid'),
            $this->line('123', 'Pegawai Rusak'),
        ]));

        $response = $this->get(route('imports.errors', $batch));

        $response->assertOk()->assertDownload('laporan-kesalahan-impor-'.$batch->id.'.csv');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Pegawai Rusak', $content);
        $this->assertStringContainsString('18 digit', $content);
        $this->assertStringNotContainsString('Pegawai Valid', $content);
    }

    public function test_cancel_removes_staging_rows(): void
    {
        $batch = $this->runValidation($this->prepare([$this->line($this->nip(1), 'A')]));

        $this->post(route('imports.cancel', $batch));

        $this->assertSame(0, ImportStagingRow::count());
        $this->assertSame('dibatalkan', $batch->fresh()->status);
    }
}
