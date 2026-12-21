<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeRankHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelineEventDetailTest extends TestCase
{
    use RefreshDatabase;

    private function employeeWithRank(): array
    {
        $e = Employee::factory()->create([
            'employment_type' => 'PNS', 'cpns_tmt' => '2018-01-01', 'pns_tmt' => '2019-03-01',
        ]);
        $h = EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Penata Muda', 'grade' => 'III/a',
            'effective_tmt' => '2019-03-01', 'origin' => 'awal',
        ]);

        return [$e, EmployeeCareerEvent::where('rank_history_id', $h->id)->firstOrFail()];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        [$e, $event] = $this->employeeWithRank();

        $this->get(route('employees.timeline.event', [$e->id, $event->id]))
            ->assertRedirect(route('login'));
    }

    public function test_detail_shows_event_data_and_source_link(): void
    {
        [$e, $event] = $this->employeeWithRank();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.event', [$e->id, $event->id]))
            ->assertOk()
            ->assertSee($event->title)
            ->assertSee('III/a')
            ->assertSee('01-03-2019')
            ->assertSee(route('employees.show', ['employee' => $e->id, 'tab' => 'riwayat']), false);
    }

    public function test_master_event_has_no_source_button(): void
    {
        [$e] = $this->employeeWithRank();
        $cpns = EmployeeCareerEvent::where('employee_id', $e->id)->where('category', 'cpns')->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.event', [$e->id, $cpns->id]))
            ->assertOk()
            ->assertSee('data induk pegawai');
    }

    public function test_event_of_another_employee_returns_404(): void
    {
        [$a, $eventA] = $this->employeeWithRank();
        $b = Employee::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.event', [$b->id, $eventA->id]))
            ->assertNotFound();
    }

    public function test_timeline_page_links_each_item_to_its_detail(): void
    {
        [$e, $event] = $this->employeeWithRank();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline', $e))
            ->assertOk()
            ->assertSee(route('employees.timeline.event', [$e->id, $event->id]), false);
    }

    public function test_create_employee_route_is_not_swallowed_by_show_route(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('employees.create'))
            ->assertOk();
    }
}
