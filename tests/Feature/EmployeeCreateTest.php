<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeCreateTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'nip' => '199001012015011001',
            'full_name' => 'Budi Dummy',
            'birth_place' => 'Padang',
            'birth_date' => '1990-01-01',
            'cpns_tmt' => '2015-01-01',
            'pns_tmt' => '2016-03-01',
            'rank_name' => 'Penata Muda',
            'grade' => 'III/a',
            'rank_tmt' => '2016-03-01',
            'position_name' => 'Dosen',
            'position_level' => 'Asisten Ahli',
            'employment_status' => 'aktif',
        ], $override);
    }

    private function login(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_guest_cannot_open_or_submit_form(): void
    {
        $this->get('/pegawai/tambah')->assertRedirect('/login');
        $this->post('/pegawai', $this->payload())->assertRedirect('/login');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_form_page_opens(): void
    {
        $this->login();

        $this->get('/pegawai/tambah')->assertOk()->assertSee('Tambah Pegawai');
    }

    public function test_valid_data_is_saved_with_initial_rank_history(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload())->assertSessionHasNoErrors();

        $employee = Employee::where('nip', '199001012015011001')->firstOrFail();
        $this->assertSame('manual', $employee->source);
        $this->assertSame('aktif', $employee->employment_status);
        $this->assertCount(1, $employee->rankHistories);
        $this->assertSame('III/a', $employee->rankHistories->first()->grade);
        $this->assertSame('awal', $employee->rankHistories->first()->origin);
        $this->assertSame('2016-03-01', $employee->rankHistories->first()->effective_tmt->toDateString());
    }

    public function test_redirects_to_detail_page_after_save(): void
    {
        $this->login();

        $response = $this->post('/pegawai', $this->payload());

        $employee = Employee::where('nip', '199001012015011001')->firstOrFail();
        $response->assertRedirect(route('employees.show', $employee));
        $this->assertFalse(session()->has('warning'));
    }

    public function test_duplicate_nip_is_rejected(): void
    {
        $this->login();
        Employee::factory()->create(['nip' => '199001012015011001']);

        $this->post('/pegawai', $this->payload())->assertSessionHasErrors('nip');
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_nip_with_spaces_is_normalized(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['nip' => '1990 0101 2015 0110 01']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employees', ['nip' => '199001012015011001']);
    }

    public function test_invalid_nip_is_rejected(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['nip' => '123']))->assertSessionHasErrors('nip');
        $this->post('/pegawai', $this->payload(['nip' => '19900101201501100A']))->assertSessionHasErrors('nip');
        $this->post('/pegawai', $this->payload(['nip' => '']))->assertSessionHasErrors('nip');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_name_is_required(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['full_name' => '']))->assertSessionHasErrors('full_name');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_minimal_data_is_saved_and_flagged_incomplete(): void
    {
        $this->login();

        $this->post('/pegawai', ['nip' => '199001012015011001', 'full_name' => 'Minimal Dummy'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('warning');

        $employee = Employee::where('nip', '199001012015011001')->firstOrFail();
        $this->assertSame('aktif', $employee->employment_status);
        $this->assertCount(0, $employee->rankHistories);
        $this->assertTrue($employee->isIncomplete());
    }

    public function test_pns_tmt_cannot_be_before_cpns_tmt(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['cpns_tmt' => '2016-01-01', 'pns_tmt' => '2015-01-01']))
            ->assertSessionHasErrors('pns_tmt');
    }

    public function test_rank_tmt_required_when_grade_given(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['rank_tmt' => '']))->assertSessionHasErrors('rank_tmt');
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_future_birth_date_and_bad_references_are_rejected(): void
    {
        $this->login();

        $this->post('/pegawai', $this->payload(['birth_date' => now()->addYear()->toDateString()]))
            ->assertSessionHasErrors('birth_date');
        $this->post('/pegawai', $this->payload(['organizational_unit_id' => 9999]))
            ->assertSessionHasErrors('organizational_unit_id');
        $this->post('/pegawai', $this->payload(['employment_status' => 'ngawur']))
            ->assertSessionHasErrors('employment_status');
    }

    public function test_old_input_is_kept_when_validation_fails(): void
    {
        $this->login();

        $this->from('/pegawai/tambah')
            ->post('/pegawai', $this->payload(['nip' => '123']))
            ->assertRedirect('/pegawai/tambah')
            ->assertSessionHasInput('full_name', 'Budi Dummy');
    }
}
