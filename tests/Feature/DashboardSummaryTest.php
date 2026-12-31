<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\DashboardSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_only_this_month_and_skips_cancelled(): void
    {
        $this->travelTo('2026-12-15');
        $this->actingAs(User::factory()->create());

        foreach ([['2026-12-01', 'upcoming'], ['2026-12-01', 'selesai'], ['2026-12-01', 'dibatalkan'], ['2027-01-01', 'upcoming']] as [$date, $status]) {
            $e = Employee::factory()->create(['birth_date' => '1990-01-01', 'employment_type' => 'PNS', 'employment_status' => 'aktif']);
            KgbRecord::create([
                'employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
                'planned_tmt' => $date, 'status' => $status,
            ]);
        }

        $data = app(DashboardSummaryService::class)->summary();

        $this->assertSame(4, $data['total']);
        $this->assertCount(2, $data['groups']['KGB']);
        $this->assertSame(1, $data['groups']['KGB']->where('done', true)->count());
        $this->get(route('dashboard'))->assertOk()->assertSee('KGB bulan ini');
    }
}
