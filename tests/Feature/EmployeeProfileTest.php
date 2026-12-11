<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeChangeFlag;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15');
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(array $override = []): Employee
    {
        return Employee::factory()->create($override + [
            'nip' => '197002131995011001',
            'full_name' => 'Pegawai Profil',
            'birth_place' => 'Padang',
            'birth_date' => '1970-02-13',
            'gender' => 'L',
            'employment_type' => 'PNS',
            'employment_status' => 'aktif',
            'cpns_tmt' => '1995-01-01',
            'pns_tmt' => '1996-01-01',
            'grade' => 'III/d',
            'rank_name' => 'Penata Tingkat I',
            'rank_tmt' => '2023-04-01',
            'position_name' => 'Pranata Humas Ahli Madya',
            'retirement_date' => '2030-03-01',
        ]);
    }

    public function test_guest_is_redirected(): void
    {
        $employee = $this->employee();
        auth()->logout();

        $this->get(route('employees.show', $employee))->assertRedirect('/login');
    }

    public function test_profile_shows_identity_and_career_data_from_database(): void
    {
        $employee = $this->employee();

        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Pegawai Profil')
            ->assertSee('197002131995011001')
            ->assertSee('Padang, 13-02-1970')
            ->assertSee('Laki-laki')
            ->assertSee('Penata Tingkat I')
            ->assertSee('III/d')
            ->assertSee('01-04-2023')
            ->assertSee($employee->organizationalUnit->name)
            ->assertSee($employee->department->name);
    }

    public function test_age_and_service_length_are_calculated_from_dates(): void
    {
        $employee = $this->employee();

        // 13-02-1970 -> 15-12-2026 = 56 tahun 10 bulan; 01-01-1995 -> 15-12-2026 = 31 tahun 11 bulan
        $this->get(route('employees.show', $employee))
            ->assertSee('56 tahun 10 bulan')
            ->assertSee('31 tahun 11 bulan')
            ->assertSee('sejak 01-01-1995');
    }

    public function test_retirement_remaining_time_and_label(): void
    {
        $pns = $this->employee();
        $pppk = $this->employee([
            'nip' => '199512252024211051', 'employment_type' => 'PPPK', 'pns_tmt' => null,
            'retirement_date' => '2029-03-01',
        ]);

        // 15-12-2026 -> 01-03-2030 = 3 tahun 2 bulan
        $this->get(route('employees.show', $pns))
            ->assertSee('TMT pensiun')
            ->assertSee('01-03-2030')
            ->assertSee('sisa 3 tahun 2 bulan')
            ->assertSee('Belum pensiun');

        $this->get(route('employees.show', $pppk))
            ->assertSee('Akhir kontrak')
            ->assertSee('01-03-2029');
    }

    public function test_passed_retirement_date_and_retired_status(): void
    {
        $passed = $this->employee(['retirement_date' => '2026-01-01']);
        $retired = $this->employee(['nip' => '197002131995011002', 'employment_status' => 'pensiun']);

        $this->get(route('employees.show', $passed))->assertSee('Telah lewat')->assertSee('periksa status');
        $this->get(route('employees.show', $retired))->assertSee('Sudah pensiun');
    }

    public function test_highest_education_is_chosen_by_level(): void
    {
        $employee = $this->employee();
        foreach ([['SMA', 'IPA', 2008], ['S2', 'Agribisnis', 2020], ['S1', 'Agronomi', 2014]] as [$level, $prodi, $year]) {
            EmployeeEducation::create(['employee_id' => $employee->id, 'level' => $level, 'study_program' => $prodi, 'graduation_year' => $year]);
        }

        $this->get(route('employees.show', $employee))
            ->assertViewHas('summary', fn ($s) => $s['highest_education']->level === 'S2')
            ->assertSee('Agribisnis (2020)');
    }

    public function test_counts_come_from_history_tables_and_kgb_is_not_invented(): void
    {
        $employee = $this->employee();
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'grade' => 'III/c', 'effective_tmt' => '2019-04-01', 'origin' => 'awal']);
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'grade' => 'III/d', 'effective_tmt' => '2023-04-01', 'origin' => 'kenaikan_pangkat']);
        EmployeePositionHistory::create(['employee_id' => $employee->id, 'position_name' => 'Pranata Humas Ahli Muda', 'effective_tmt' => '2018-01-01', 'origin' => 'impor']);

        $this->get(route('employees.show', $employee))
            ->assertViewHas('summary', fn ($s) => $s['counts']['rank_histories'] === 2
                && $s['counts']['rank_promotions'] === 1
                && $s['counts']['position_histories'] === 1
                && $s['counts']['position_promotions'] === 0
                && $s['counts']['kgb'] === null)
            ->assertSee('Belum tersedia');
    }

    public function test_missing_data_is_listed_and_pppk_is_not_asked_for_pns_tmt(): void
    {
        $incomplete = Employee::factory()->create([
            'nip' => '197002131995011009', 'full_name' => 'Data Kosong', 'birth_date' => null, 'gender' => null,
            'employment_type' => 'PNS', 'cpns_tmt' => null, 'pns_tmt' => null, 'grade' => null, 'rank_tmt' => null,
            'position_name' => null, 'organizational_unit_id' => null, 'department_id' => null, 'retirement_date' => null,
        ]);

        $this->get(route('employees.show', $incomplete))
            ->assertSee('Data yang perlu dilengkapi')
            ->assertViewHas('summary', fn ($s) => in_array('TMT PNS', $s['missing'], true)
                && $s['completeness']['filled'] + count($s['missing']) === $s['completeness']['total']);

        $pppk = $this->employee(['nip' => '199512252024211051', 'employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->get(route('employees.show', $pppk))
            ->assertViewHas('summary', fn ($s) => ! in_array('TMT PNS', $s['missing'], true));
    }

    public function test_pending_import_changes_are_flagged_on_profile(): void
    {
        $employee = $this->employee();
        $batch = ImportBatch::create([
            'file_name' => 'x.xlsx', 'stored_path' => 'imports/x.xlsx', 'file_hash' => str_repeat('a', 64), 'header_row' => 1,
        ]);
        EmployeeChangeFlag::create([
            'employee_id' => $employee->id, 'import_batch_id' => $batch->id, 'field_name' => 'grade',
            'old_value' => 'III/c', 'new_value' => 'III/d', 'status' => 'menunggu',
        ]);

        $this->get(route('employees.show', $employee))->assertSee('perubahan data dari impor');
    }

    public function test_history_tables_are_present_on_the_page(): void
    {
        $employee = $this->employee();
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'grade' => 'III/d', 'effective_tmt' => '2023-04-01']);
        EmployeePositionHistory::create(['employee_id' => $employee->id, 'position_name' => 'Pranata Humas Ahli Madya', 'effective_tmt' => '2020-12-14', 'origin' => 'impor']);
        EmployeeEducation::create(['employee_id' => $employee->id, 'level' => 'S2', 'study_program' => 'Agribisnis', 'graduation_year' => 2005]);

        $this->get(route('employees.show', $employee))
            ->assertSee('Riwayat pangkat')
            ->assertSee('14-12-2020')
            ->assertSee('Riwayat jabatan')
            ->assertSee('Pendidikan');
    }

    public function test_unknown_employee_is_404(): void
    {
        $this->get('/pegawai/99999')->assertNotFound();
    }
}
