<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use App\Models\ImportBatch;
use App\Models\ImportStagingRow;
use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Services\EmployeeImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\UsesTempStorage;
use Tests\TestCase;

/**
 * Menguji format file "career_siap_impor.xlsx" (24 kolom): pendidikan, riwayat jabatan,
 * jenis kelamin, jenis pegawai (PNS/PPPK), dan pensiun berbentuk tahun + bulan.
 */
class EmployeeImportCareerFileTest extends TestCase
{
    use RefreshDatabase, UsesTempStorage;

    private const HEADERS = [
        'no', 'nip', 'full_name', 'birth_place', 'birth_date', 'cpns_tmt', 'pns_tmt', 'rank_name', 'grade',
        'rank_tmt', 'service_years', 'service_month', 'unit_name', 'department_name', 'position_name',
        'position_tmt', 'position_level', 'employment_status', 'retirement_date_years',
        'retirement_date_month', 'gender', 'education_level', 'study_program', 'graduation_year',
    ];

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
                if (is_int($value)) {
                    $sheet->setCellValue([$c + 1, $r + 1], $value);
                } elseif (is_string($value) && $value !== '') {
                    $sheet->setCellValueExplicit([$c + 1, $r + 1], $value, DataType::TYPE_STRING);
                }
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'career.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function careerRows(): array
    {
        return [
            self::HEADERS,
            [1, '197002131995011001', 'Pegawai Satu', 'Padang', '13-02-1970', '01-01-1995', '', 'Penata Tingkat I', 'III/d',
                '01-04-2023', 31, 11, 'Akademik, Kemahasiswaan dan Alumni', 'Tim Kerja Humas',
                'Pranata Hubungan Masyarakat Ahli Madya', '14-12-2020', '', 'PNS', 2030, 3, 'L', 'S2', 'Agribisnis', 2005],
            [2, '199512252024211051', 'Pegawai Dua', 'Solok', '25-12-1995', '01-11-2024', '', '', 'IX',
                '01-04-2024', 2, 1, 'Jurusan', 'Jurusan Budidaya Tanaman',
                'Pengelola Laboratorium', '01-04-2024', '', 'PPPK', 2029, 3, 'P', 'D3', 'Perpustakaan', 2020],
        ];
    }

    private function validatedBatch(array $rows, ?array $mapping = null): ImportBatch
    {
        $this->post('/impor-pegawai', ['file' => $this->xlsx($rows)])->assertSessionHasNoErrors();
        $batch = ImportBatch::latest('id')->firstOrFail();

        $batch->update(['column_mapping' => $mapping ?? app(EmployeeImportService::class)->suggestMapping($rows[0])]);
        $this->post(route('imports.validate', $batch))->assertRedirect(route('imports.report', $batch));

        return $batch->fresh();
    }

    private function runSync(ImportBatch $batch, array $units = [], array $departments = [])
    {
        return $this->post(route('imports.sync', $batch), [
            'confirm' => 1, 'create_units' => $units, 'create_departments' => $departments,
        ]);
    }

    private function careerSync(): ImportBatch
    {
        $batch = $this->validatedBatch($this->careerRows());
        $this->runSync(
            $batch,
            ['Akademik, Kemahasiswaan dan Alumni', 'Jurusan'],
            ['Tim Kerja Humas', 'Jurusan Budidaya Tanaman']
        )->assertRedirect(route('imports.result', $batch));

        return $batch->fresh();
    }

    public function test_all_columns_of_the_career_file_are_mapped_automatically(): void
    {
        $mapping = app(EmployeeImportService::class)->suggestMapping(self::HEADERS);

        $expected = [
            'nip' => 1, 'full_name' => 2, 'birth_place' => 3, 'birth_date' => 4, 'cpns_tmt' => 5, 'pns_tmt' => 6,
            'rank_name' => 7, 'grade' => 8, 'rank_tmt' => 9, 'service_years' => 10, 'service_months' => 11,
            'unit_name' => 12, 'department_name' => 13, 'position_name' => 14, 'position_tmt' => 15,
            'position_level' => 16, 'employment_type' => 17, 'retirement_year' => 18, 'retirement_month' => 19,
            'gender' => 20, 'education_level' => 21, 'study_program' => 22, 'graduation_year' => 23,
        ];
        foreach ($expected as $key => $index) {
            $this->assertSame($index, $mapping[$key], "Kolom {$key} tidak terpetakan ke indeks {$index}");
        }
        $this->assertNull($mapping['employment_status']);
        $this->assertNull($mapping['retirement_date']);
    }

    public function test_career_file_passes_validation_without_errors(): void
    {
        $batch = $this->validatedBatch($this->careerRows());

        $this->assertSame(0, $batch->error_rows);
        $this->assertSame(2, $batch->new_rows);

        $pns = ImportStagingRow::where('import_batch_id', $batch->id)->where('row_number', 2)->firstOrFail();
        $this->assertSame('2030-03-01', $pns->normalized_data['retirement_date']);
        $this->assertArrayNotHasKey('retirement_year', $pns->normalized_data);
        $this->assertSame('S2', $pns->normalized_data['education_level']);
        $this->assertSame('PNS', $pns->normalized_data['employment_type']);
        $this->assertSame('L', $pns->normalized_data['gender']);
    }

    public function test_career_file_creates_complete_employees(): void
    {
        $batch = $this->careerSync();

        $pns = Employee::where('nip', '197002131995011001')->firstOrFail();
        $this->assertSame('L', $pns->gender);
        $this->assertSame('PNS', $pns->employment_type);
        $this->assertSame('aktif', $pns->employment_status);
        $this->assertSame('2030-03-01', $pns->retirement_date->toDateString());
        $this->assertNull($pns->pns_tmt);
        $this->assertSame('III/d', $pns->grade);

        $unit = OrganizationalUnit::where('name', 'Akademik, Kemahasiswaan dan Alumni')->firstOrFail();
        $department = Department::where('name', 'Tim Kerja Humas')->firstOrFail();
        $this->assertSame($unit->id, $pns->organizational_unit_id);
        $this->assertSame($department->id, $pns->department_id);
        $this->assertSame($unit->id, $department->organizational_unit_id);

        $rank = $pns->rankHistories()->get();
        $this->assertCount(1, $rank);
        $this->assertSame('2023-04-01', $rank->first()->effective_tmt->toDateString());
        $this->assertSame('impor', $rank->first()->origin);

        $position = $pns->positionHistories()->get();
        $this->assertCount(1, $position);
        $this->assertSame('2020-12-14', $position->first()->effective_tmt->toDateString());
        $this->assertSame('Pranata Hubungan Masyarakat Ahli Madya', $position->first()->position_name);

        $education = $pns->educations()->get();
        $this->assertCount(1, $education);
        $this->assertSame('S2', $education->first()->level);
        $this->assertSame('Agribisnis', $education->first()->study_program);
        $this->assertSame(2005, (int) $education->first()->graduation_year);

        $pppk = Employee::where('nip', '199512252024211051')->firstOrFail();
        $this->assertSame('PPPK', $pppk->employment_type);
        $this->assertSame('P', $pppk->gender);
        $this->assertSame('2029-03-01', $pppk->retirement_date->toDateString());
        $this->assertNull($pppk->pns_tmt);
        $this->assertFalse($pppk->isIncomplete());
        $this->assertSame('D3', $pppk->educations()->first()->level);
        $this->assertSame('2024-04-01', $pppk->positionHistories()->first()->effective_tmt->toDateString());

        $this->assertSame(2, $batch->new_rows);
    }

    public function test_importing_the_career_file_twice_creates_no_duplicates(): void
    {
        $this->careerSync();

        $second = $this->validatedBatch($this->careerRows());
        $this->assertSame(2, $second->unchanged_rows);
        $this->runSync($second);

        $this->assertSame(2, Employee::count());
        $this->assertSame(2, EmployeeRankHistory::count());
        $this->assertSame(2, EmployeePositionHistory::count());
        $this->assertSame(2, EmployeeEducation::count());
        $this->assertSame(0, $second->fresh()->new_rows);
    }

    public function test_education_is_added_to_existing_employee_even_when_other_data_is_unchanged(): void
    {
        Employee::factory()->create(['nip' => '199001012015011001', 'full_name' => 'Pegawai Lama']);

        $rows = [
            ['nip', 'full_name', 'education_level', 'study_program', 'graduation_year'],
            ['199001012015011001', 'Pegawai Lama', 'S1', 'Agronomi', 2014],
        ];
        $mapping = ['nip' => 0, 'full_name' => 1, 'education_level' => 2, 'study_program' => 3, 'graduation_year' => 4];

        $batch = $this->validatedBatch($rows, $mapping);
        $this->assertSame(1, $batch->unchanged_rows);
        $this->runSync($batch);

        $this->assertSame(1, EmployeeEducation::count());
        $this->assertSame('Agronomi', EmployeeEducation::first()->study_program);

        // Impor ulang tidak menggandakan, dan program studi yang dikoreksi memperbarui baris yang sama.
        $rows[1][3] = 'Agronomi Tropika';
        $again = $this->validatedBatch($rows, $mapping);
        $this->runSync($again);

        $this->assertSame(1, EmployeeEducation::count());
        $this->assertSame('Agronomi Tropika', EmployeeEducation::first()->study_program);
    }

    public function test_a_new_degree_is_added_without_removing_the_old_one(): void
    {
        $employee = Employee::factory()->create(['nip' => '199001012015011001', 'full_name' => 'Pegawai Lama']);
        EmployeeEducation::create(['employee_id' => $employee->id, 'level' => 'S1', 'study_program' => 'Agronomi', 'graduation_year' => 2014, 'origin' => 'impor']);

        $rows = [
            ['nip', 'full_name', 'education_level', 'study_program', 'graduation_year'],
            ['199001012015011001', 'Pegawai Lama', 'S2', 'Agribisnis', 2020],
        ];
        $batch = $this->validatedBatch($rows, ['nip' => 0, 'full_name' => 1, 'education_level' => 2, 'study_program' => 3, 'graduation_year' => 4]);
        $this->runSync($batch);

        $this->assertSame(2, $employee->educations()->count());
    }

    public function test_validation_rules_for_new_columns(): void
    {
        $rows = [
            ['nip', 'full_name', 'gender', 'education_level', 'retirement_year', 'retirement_month'],
            ['199001012015011001', 'A', 'L', 'S1', 2030, 3],
            ['199001022015011002', 'B', 'X', '', 2030, ''],
            ['199001032015011003', 'C', 'P', 'S9', 2030, 13],
            ['199001042015011004', 'D', 'P', 'S9', '', ''],
        ];
        $batch = $this->validatedBatch($rows, [
            'nip' => 0, 'full_name' => 1, 'gender' => 2, 'education_level' => 3,
            'retirement_year' => 4, 'retirement_month' => 5,
        ]);
        $row = fn (int $n) => ImportStagingRow::where('import_batch_id', $batch->id)->where('row_number', $n)->firstOrFail();

        $this->assertSame('baru', $row(2)->result);
        $this->assertSame('2030-03-01', $row(2)->normalized_data['retirement_date']);

        $this->assertSame('error', $row(3)->result);
        $this->assertStringContainsString('berpasangan', implode(' ', $row(3)->errors));
        $this->assertStringContainsString('tidak dikenal', implode(' ', $row(3)->warnings));

        $this->assertSame('error', $row(4)->result);
        $this->assertStringContainsString('1 sampai 12', implode(' ', $row(4)->errors));

        $this->assertSame('baru', $row(5)->result);
        $this->assertNull($row(5)->normalized_data['education_level']);
        $this->assertStringContainsString('tidak dikenal', implode(' ', $row(5)->warnings));
    }

    public function test_education_level_spellings_are_normalised(): void
    {
        $rows = [
            ['nip', 'full_name', 'education_level'],
            ['199001012015011001', 'A', 'D-III'],
            ['199001022015011002', 'B', 's-1'],
            ['199001032015011003', 'C', 'D IV'],
        ];
        $batch = $this->validatedBatch($rows, ['nip' => 0, 'full_name' => 1, 'education_level' => 2]);

        $levels = ImportStagingRow::where('import_batch_id', $batch->id)->orderBy('row_number')->get()
            ->map(fn ($r) => $r->normalized_data['education_level'])->all();

        $this->assertSame(['D3', 'S1', 'D4'], $levels);
    }

    public function test_pppk_without_pns_tmt_gets_no_pns_tmt_warning(): void
    {
        $batch = $this->validatedBatch($this->careerRows());
        $row = fn (int $n) => ImportStagingRow::where('import_batch_id', $batch->id)->where('row_number', $n)->firstOrFail();

        $this->assertStringContainsString('TMT PNS kosong', implode(' ', $row(2)->warnings ?? []));
        $this->assertStringNotContainsString('TMT PNS kosong', implode(' ', $row(3)->warnings ?? []));
    }

    public function test_manual_form_saves_gender_and_employment_type(): void
    {
        $this->post('/pegawai', [
            'nip' => '199001012015011001', 'full_name' => 'Pegawai Manual',
            'gender' => 'P', 'employment_type' => 'PPPK',
        ])->assertSessionHasNoErrors();

        $employee = Employee::where('nip', '199001012015011001')->firstOrFail();
        $this->assertSame('P', $employee->gender);
        $this->assertSame('PPPK', $employee->employment_type);

        $this->post('/pegawai', ['nip' => '199001012015011002', 'full_name' => 'X', 'gender' => 'Z'])
            ->assertSessionHasErrors('gender');
    }

    public function test_detail_page_shows_education_and_position_history(): void
    {
        $this->careerSync();
        $employee = Employee::where('nip', '197002131995011001')->firstOrFail();

        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Agribisnis')
            ->assertSee('Pranata Hubungan Masyarakat Ahli Madya')
            ->assertSee('Laki-laki');
    }
}
