<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeListTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/pegawai')->assertRedirect('/login');
    }

    public function test_list_shows_employees(): void
    {
        $this->login();
        Employee::factory()->create(['full_name' => 'Budi Dummy']);

        $this->get('/pegawai')->assertOk()->assertSee('Budi Dummy');
    }

    public function test_search_by_name_and_nip(): void
    {
        $this->login();
        Employee::factory()->create(['full_name' => 'Budi Dummy', 'nip' => '199001012015011001']);
        Employee::factory()->create(['full_name' => 'Sari Dummy', 'nip' => '199002022016022002']);

        $this->get('/pegawai?q=Budi')->assertSee('Budi Dummy')->assertDontSee('Sari Dummy');
        $this->get('/pegawai?q=199002')->assertSee('Sari Dummy')->assertDontSee('Budi Dummy');
    }

    public function test_filter_by_unit(): void
    {
        $this->login();
        $a = Employee::factory()->create(['full_name' => 'Pegawai Unit A']);
        Employee::factory()->create(['full_name' => 'Pegawai Unit B']);

        $this->get('/pegawai?unit='.$a->organizational_unit_id)
            ->assertSee('Pegawai Unit A')
            ->assertDontSee('Pegawai Unit B');
    }

    public function test_filter_by_status(): void
    {
        $this->login();
        Employee::factory()->create(['full_name' => 'Masih Aktif', 'employment_status' => 'aktif']);
        Employee::factory()->create(['full_name' => 'Sudah Pensiun', 'employment_status' => 'pensiun']);

        $this->get('/pegawai?status=pensiun')
            ->assertSee('Sudah Pensiun')
            ->assertDontSee('Masih Aktif');
    }

    public function test_invalid_filter_is_rejected(): void
    {
        $this->login();

        $this->get('/pegawai?status=ngawur')->assertSessionHasErrors('status');
    }

    public function test_pagination_shows_15_per_page(): void
    {
        $this->login();
        Employee::factory(20)->create();

        $this->get('/pegawai')->assertViewHas('employees', fn ($p) => $p->count() === 15 && $p->total() === 20);
        $this->get('/pegawai?page=2')->assertViewHas('employees', fn ($p) => $p->count() === 5);
    }

    public function test_empty_state_is_shown(): void
    {
        $this->login();

        $this->get('/pegawai?q=tidakada')->assertOk()->assertSee('Tidak ada pegawai yang sesuai');
    }

    public function test_detail_page_shows_employee(): void
    {
        $this->login();
        $employee = Employee::factory()->create(['full_name' => 'Detail Dummy']);

        $this->get('/pegawai/'.$employee->id)->assertOk()->assertSee('Detail Dummy')->assertSee($employee->nip);
    }

    public function test_detail_of_unknown_employee_is_404(): void
    {
        $this->login();

        $this->get('/pegawai/99999')->assertNotFound();
    }
}
