<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use App\Services\CareerTimelineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareerTimelineSyncTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): Employee
    {
        return Employee::factory()->create([
            'employment_type' => 'PNS',
            'cpns_tmt' => '2018-01-01',
            'pns_tmt' => '2019-03-01',
        ]);
    }

    public function test_master_events_created_once_and_updated_without_duplicate(): void
    {
        $e = $this->employee();

        $this->assertSame(1, EmployeeCareerEvent::where('employee_id', $e->id)->where('category', 'cpns')->count());
        $this->assertSame(1, EmployeeCareerEvent::where('employee_id', $e->id)->where('category', 'pns')->count());

        $e->update(['pns_tmt' => '2019-04-01']);

        $pns = EmployeeCareerEvent::where('employee_id', $e->id)->where('category', 'pns')->get();
        $this->assertCount(1, $pns);
        $this->assertSame('2019-04-01', $pns->first()->event_date->toDateString());
    }

    public function test_rank_history_appears_once_and_follows_updates(): void
    {
        $e = $this->employee();
        $h = EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Penata Muda', 'grade' => 'III/a',
            'effective_tmt' => '2019-03-01', 'origin' => 'awal',
        ]);
        $h->update(['effective_tmt' => '2019-04-01']);
        $h->update(['rank_name' => 'Penata Muda Tk. I']);

        $events = EmployeeCareerEvent::where('rank_history_id', $h->id)->get();
        $this->assertCount(1, $events);
        $this->assertSame('pangkat', $events->first()->category);
        $this->assertSame('2019-04-01', $events->first()->event_date->toDateString());
    }

    public function test_promotion_position_uses_functional_category(): void
    {
        $e = $this->employee();
        $a = EmployeePositionHistory::forceCreate([
            'employee_id' => $e->id, 'position_name' => 'Asisten Ahli',
            'effective_tmt' => '2020-01-01', 'origin' => 'impor',
        ]);
        $b = EmployeePositionHistory::forceCreate([
            'employee_id' => $e->id, 'position_name' => 'Lektor',
            'effective_tmt' => '2023-01-01', 'origin' => 'kenaikan_jabatan',
        ]);

        $this->assertSame('perpindahan_jabatan', EmployeeCareerEvent::where('position_history_id', $a->id)->value('category'));
        $this->assertSame('jabatan_fungsional', EmployeeCareerEvent::where('position_history_id', $b->id)->value('category'));
    }

    public function test_education_event_disappears_when_year_removed(): void
    {
        $e = $this->employee();
        $edu = EmployeeEducation::forceCreate([
            'employee_id' => $e->id, 'level' => 'S1', 'study_program' => 'Agribisnis',
            'graduation_year' => 2015, 'origin' => 'impor',
        ]);
        $this->assertSame(1, EmployeeCareerEvent::where('education_id', $edu->id)->count());

        $edu->update(['graduation_year' => null]);
        $this->assertSame(0, EmployeeCareerEvent::where('education_id', $edu->id)->count());
    }

    public function test_deleting_source_row_removes_event_without_fk_error(): void
    {
        $e = $this->employee();
        $h = EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'grade' => 'III/a', 'effective_tmt' => '2019-03-01', 'origin' => 'awal',
        ]);

        $h->delete();

        $this->assertSame(0, EmployeeCareerEvent::where('rank_history_id', $h->id)->count());
    }

    public function test_record_source_is_idempotent_for_future_modules(): void
    {
        $e = $this->employee();
        $record = \App\Models\KgbRecord::create([
            'employee_id' => $e->id,
            'basis_type' => 'tmt_pns',
            'cycle_years' => 2,
            'planned_tmt' => '2021-03-01',
            'status' => 'upcoming',
        ]);

        $svc = app(CareerTimelineService::class);
        $attrs = ['category' => 'kgb', 'event_date' => '2021-03-01', 'title' => 'KGB 2021'];

        $svc->recordSource('kgb_record_id', $record->id, $e->id, $attrs);
        $svc->recordSource('kgb_record_id', $record->id, $e->id, ['title' => 'KGB 2021 (revisi)'] + $attrs);

        $events = EmployeeCareerEvent::where('kgb_record_id', $record->id)->get();
        $this->assertCount(1, $events);
        $this->assertSame('KGB 2021 (revisi)', $events->first()->title);
    }

    public function test_record_source_rejects_unknown_column_and_category(): void
    {
        $e = $this->employee();
        $svc = app(CareerTimelineService::class);

        $this->expectException(\InvalidArgumentException::class);
        $svc->recordSource('employee_id', 1, $e->id, ['category' => 'kgb', 'event_date' => '2021-03-01', 'title' => 'x']);
    }

    public function test_rebuild_does_not_create_duplicates(): void
    {
        $e = $this->employee();
        EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'grade' => 'III/a', 'effective_tmt' => '2019-03-01', 'origin' => 'awal',
        ]);
        $before = EmployeeCareerEvent::where('employee_id', $e->id)->count();

        app(CareerTimelineService::class)->rebuildEmployee($e);
        app(CareerTimelineService::class)->rebuildEmployee($e);

        $this->assertSame($before, EmployeeCareerEvent::where('employee_id', $e->id)->count());
    }
}
