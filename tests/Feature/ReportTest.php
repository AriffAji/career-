<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_pages_and_downloads(): void
    {
        $this->travelTo('2026-12-15');
        $this->actingAs(User::factory()->create());

        foreach ([['2026-11-01', 'selesai'], ['2026-11-01', 'upcoming'], ['2027-01-01', 'upcoming']] as [$date, $status]) {
            $e = Employee::factory()->create(['birth_date' => '1990-01-01', 'employment_type' => 'PNS', 'employment_status' => 'aktif']);
            KgbRecord::create([
                'employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
                'planned_tmt' => $date, 'status' => $status,
            ]);
        }

        $service = app(ReportService::class);
        $this->assertCount(2, $service->rows(['year' => 2026, 'month' => 11]));
        $this->assertCount(1, $service->rows(['year' => 2026, 'category' => 'selesai']));

        $query = ['year' => 2026, 'month' => 11];
        $this->get(route('reports.index', $query))->assertOk()->assertSee('Rekap');
        $this->get(route('reports.print', $query))->assertOk();
        $this->get(route('reports.pdf', $query))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('reports.excel', $query))->assertOk()->assertDownload('laporan-2026-11.xlsx');
    }
}
