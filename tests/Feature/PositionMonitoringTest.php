<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\PositionNeed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected(): void
    {
        $this->get(route('positions.index'))->assertRedirect(route('login'));
    }

    public function test_pages_and_formasi_count(): void
    {
        $this->actingAs(User::factory()->create());
        $dep = Department::forceCreate(['name' => 'Jurusan Uji']);
        $e = Employee::factory()->create([
            'full_name' => 'Pegawai Jabatan', 'department_id' => $dep->id,
            'position_name' => 'Lektor', 'employment_status' => 'aktif',
        ]);

        $this->get(route('positions.index'))->assertOk()->assertSee('Pegawai Jabatan');
        $this->get(route('employees.position.show', $e))->assertOk();

        $data = ['department_id' => $dep->id, 'position_name' => 'Lektor', 'required_count' => 3];
        $this->post(route('positions.needs.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('positions.needs.store'), ['required_count' => 4] + $data)->assertSessionHasNoErrors();

        $this->assertSame(1, PositionNeed::count());
        $this->assertSame(1, PositionNeed::first()->filledCount());
        $this->get(route('positions.needs'))->assertOk()->assertSee('Lektor');
    }
}
