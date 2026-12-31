<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\DashboardSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_chart_and_pending(): void
    {
        $this->travelTo('2026-12-15');
        $this->actingAs(User::factory()->create());
        $dep = Department::forceCreate(['name' => 'Jurusan Uji']);

        foreach ([[$dep->id, '2026-11-01'], [null, '2027-02-01']] as [$department, $date]) {
            $e = Employee::factory()->create([
                'department_id' => $department, 'birth_date' => '1990-01-01',
                'employment_type' => 'PNS', 'employment_status' => 'aktif',
            ]);
            KgbRecord::create([
                'employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
                'planned_tmt' => $date, 'status' => 'upcoming',
            ]);
        }

        $service = app(DashboardSummaryService::class);
        $data = $service->summary();

        $this->assertCount(1, $data['pending']);
        $this->assertCount(1, $data['kgbSoon']);
        $this->assertSame(1, $data['chart'][10]['plan']);
        $this->assertCount(0, $service->summary(['department' => $dep->id])['kgbSoon']);
        $this->get(route('dashboard', ['month' => 11, 'department' => $dep->id]))->assertOk()->assertSee('Pekerjaan tertunda');
    }
}
