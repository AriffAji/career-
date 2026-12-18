<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use App\Models\User;
use App\Services\CareerTimelineService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CareerTimelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function employee(array $override = []): Employee
    {
        return Employee::factory()->create($override + [
            'nip' => '197002131995011001', 'full_name' => 'Pegawai Timeline',
            'employment_type' => 'PNS', 'cpns_tmt' => '1995-01-01', 'pns_tmt' => '1996-01-01',
        ]);
    }

    private function events(Employee $employee)
    {
        return EmployeeCareerEvent::where('employee_id', $employee->id);
    }

    public function test_cpns_and_pns_events_are_created_from_master_data(): void
    {
        $employee = $this->employee();

        $this->assertSame(2, $this->events($employee)->count());

        $cpns = $this->events($employee)->where('category', 'cpns')->firstOrFail();
        $this->assertSame('Pengangkatan sebagai CPNS', $cpns->title);
        $this->assertSame('1995-01-01', $cpns->event_date->toDateString());
        $this->assertSame('system', $cpns->origin);

        $pns = $this->events($employee)->where('category', 'pns')->firstOrFail();
        $this->assertSame('Pengangkatan sebagai PNS', $pns->title);
        $this->assertSame('1996-01-01', $pns->event_date->toDateString());
    }

    public function test_pppk_gets_pppk_title_and_no_pns_event(): void
    {
        $employee = $this->employee(['employment_type' => 'PPPK', 'pns_tmt' => null]);

        $this->assertSame(1, $this->events($employee)->count());
        $this->assertSame('Pengangkatan sebagai PPPK', $this->events($employee)->first()->title);
    }

    public function test_changing_master_dates_updates_event_without_duplicates(): void
    {
        $employee = $this->employee();

        $employee->update(['cpns_tmt' => '1995-03-01']);
        $employee->update(['full_name' => 'Nama Baru']);

        $this->assertSame(2, $this->events($employee)->count());
        $this->assertSame('1995-03-01', $this->events($employee)->where('category', 'cpns')->first()->event_date->toDateString());
    }

    public function test_rank_history_creates_one_linked_event_and_updates_it(): void
    {
        $employee = $this->employee();
        $history = EmployeeRankHistory::factory()->create([
            'employee_id' => $employee->id, 'rank_name' => 'Penata', 'grade' => 'III/c',
            'effective_tmt' => '2019-04-01', 'origin' => 'awal',
        ]);

        $event = EmployeeCareerEvent::where('rank_history_id', $history->id)->firstOrFail();
        $this->assertSame('pangkat', $event->category);
        $this->assertSame('2019-04-01', $event->event_date->toDateString());
        $this->assertSame('Pangkat/golongan Penata (III/c)', $event->title);

        $history->update(['rank_name' => 'Penata Tingkat I', 'grade' => 'III/d']);

        $this->assertSame(1, EmployeeCareerEvent::where('rank_history_id', $history->id)->count());
        $this->assertSame('Pangkat/golongan Penata Tingkat I (III/d)', $event->fresh()->title);
    }

    public function test_promotion_and_correction_titles(): void
    {
        $employee = $this->employee();
        $promotion = EmployeeRankHistory::factory()->create([
            'employee_id' => $employee->id, 'rank_name' => 'Penata Tingkat I', 'grade' => 'III/d',
            'effective_tmt' => '2023-04-01', 'origin' => 'kenaikan_pangkat',
        ]);
        $correction = EmployeeRankHistory::factory()->create([
            'employee_id' => $employee->id, 'rank_name' => null, 'grade' => 'IX',
            'effective_tmt' => '2024-04-01', 'origin' => 'koreksi',
        ]);

        $this->assertSame('Kenaikan pangkat menjadi Penata Tingkat I (III/d)',
            EmployeeCareerEvent::where('rank_history_id', $promotion->id)->first()->title);
        $this->assertSame('Koreksi pangkat menjadi (IX)',
            EmployeeCareerEvent::where('rank_history_id', $correction->id)->first()->title);
    }

    public function test_position_history_event_category_depends_on_origin(): void
    {
        $employee = $this->employee();
        $moved = EmployeePositionHistory::create([
            'employee_id' => $employee->id, 'position_name' => 'Arsiparis Ahli Muda',
            'effective_tmt' => '2018-01-01', 'origin' => 'impor',
        ]);
        $promoted = EmployeePositionHistory::create([
            'employee_id' => $employee->id, 'position_name' => 'Arsiparis Ahli Madya',
            'effective_tmt' => '2022-01-01', 'origin' => 'kenaikan_jabatan',
        ]);

        $a = EmployeeCareerEvent::where('position_history_id', $moved->id)->first();
        $this->assertSame('perpindahan_jabatan', $a->category);
        $this->assertSame('Menjabat sebagai Arsiparis Ahli Muda', $a->title);

        $b = EmployeeCareerEvent::where('position_history_id', $promoted->id)->first();
        $this->assertSame('jabatan_fungsional', $b->category);
        $this->assertSame('Kenaikan jabatan menjadi Arsiparis Ahli Madya', $b->title);
    }

    public function test_education_event_uses_year_only_and_needs_a_year(): void
    {
        $employee = $this->employee();
        $withYear = EmployeeEducation::create([
            'employee_id' => $employee->id, 'level' => 'S2', 'study_program' => 'Agribisnis', 'graduation_year' => 2005,
        ]);
        $withoutYear = EmployeeEducation::create(['employee_id' => $employee->id, 'level' => 'S1', 'study_program' => 'Agronomi']);

        $event = EmployeeCareerEvent::where('education_id', $withYear->id)->firstOrFail();
        $this->assertSame('pendidikan', $event->category);
        $this->assertSame('year', $event->date_precision);
        $this->assertSame('2005', $event->displayDate());
        $this->assertSame('Lulus S2 Agribisnis', $event->title);

        $this->assertSame(0, EmployeeCareerEvent::where('education_id', $withoutYear->id)->count());
    }

    public function test_same_source_cannot_appear_twice(): void
    {
        $employee = $this->employee();
        $history = EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'effective_tmt' => '2019-04-01']);

        $this->expectException(QueryException::class);
        EmployeeCareerEvent::create([
            'employee_id' => $employee->id, 'category' => 'pangkat', 'event_date' => '2019-04-01',
            'title' => 'Duplikat', 'rank_history_id' => $history->id,
        ]);
    }

    public function test_rebuild_command_restores_events_and_keeps_manual_ones(): void
    {
        $employee = $this->employee();
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'effective_tmt' => '2019-04-01']);
        EmployeePositionHistory::create(['employee_id' => $employee->id, 'position_name' => 'Pranata', 'effective_tmt' => '2018-01-01']);
        EmployeeEducation::create(['employee_id' => $employee->id, 'level' => 'S1', 'graduation_year' => 2014]);
        EmployeeCareerEvent::create([
            'employee_id' => $employee->id, 'category' => 'mutasi', 'event_date' => '2021-02-01',
            'title' => 'Mutasi ke Jurusan X', 'origin' => 'manual',
        ]);

        $before = $this->events($employee)->count();
        $this->assertSame(6, $before); // cpns, pns, pangkat, jabatan, pendidikan, mutasi manual

        EmployeeCareerEvent::where('origin', 'system')->delete();
        $this->assertSame(1, $this->events($employee)->count());

        Artisan::call('timeline:rebuild');
        $this->assertSame($before, $this->events($employee)->count());

        Artisan::call('timeline:rebuild');
        $this->assertSame($before, $this->events($employee)->count());
        $this->assertTrue($this->events($employee)->where('origin', 'manual')->where('title', 'Mutasi ke Jurusan X')->exists());
    }

    public function test_service_filters_and_ordering(): void
    {
        $employee = $this->employee();
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'effective_tmt' => '2019-04-01', 'origin' => 'awal']);
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'effective_tmt' => '2023-04-01', 'origin' => 'kenaikan_pangkat']);
        EmployeePositionHistory::create(['employee_id' => $employee->id, 'position_name' => 'Pranata', 'effective_tmt' => '2020-12-14']);

        $service = app(CareerTimelineService::class);

        $this->assertCount(5, $service->forEmployee($employee));
        $this->assertCount(2, $service->forEmployee($employee, ['category' => 'pangkat']));
        $this->assertCount(1, $service->forEmployee($employee, ['year' => 2023]));
        $this->assertSame('cpns', $service->forEmployee($employee, ['order' => 'asc'])->first()->category);
        $this->assertSame('pangkat', $service->forEmployee($employee, ['order' => 'desc'])->first()->category);
        $this->assertSame([2023, 2020, 2019, 1996, 1995], $service->availableYears($employee)->all());
    }

    public function test_manual_form_creates_timeline_events(): void
    {
        $this->post('/pegawai', [
            'nip' => '199001012015011001', 'full_name' => 'Pegawai Manual',
            'cpns_tmt' => '2015-01-01', 'pns_tmt' => '2016-03-01',
            'rank_name' => 'Penata Muda', 'grade' => 'III/a', 'rank_tmt' => '2016-03-01',
        ])->assertSessionHasNoErrors();

        $employee = Employee::where('nip', '199001012015011001')->firstOrFail();
        $categories = $this->events($employee)->pluck('category')->sort()->values()->all();

        $this->assertSame(['cpns', 'pangkat', 'pns'], $categories);
    }

    public function test_timeline_page_shows_events_newest_first_and_can_reverse(): void
    {
        $employee = $this->employee();
        EmployeeRankHistory::factory()->create([
            'employee_id' => $employee->id, 'rank_name' => 'Penata Tingkat I', 'grade' => 'III/d',
            'effective_tmt' => '2023-04-01', 'origin' => 'kenaikan_pangkat',
        ]);

        $this->get(route('employees.timeline', $employee))
            ->assertOk()
            ->assertSeeInOrder(['Kenaikan pangkat menjadi', 'Pengangkatan sebagai PNS', 'Pengangkatan sebagai CPNS'])
            ->assertSee('Asal data')
            ->assertSee('Lihat data asal');

        $this->get(route('employees.timeline', ['employee' => $employee, 'order' => 'asc']))
            ->assertSeeInOrder(['Pengangkatan sebagai CPNS', 'Pengangkatan sebagai PNS', 'Kenaikan pangkat menjadi']);
    }

    public function test_timeline_page_filters_by_category_and_year(): void
    {
        $employee = $this->employee();
        EmployeeEducation::create(['employee_id' => $employee->id, 'level' => 'S1', 'study_program' => 'Agronomi', 'graduation_year' => 1994]);

        $this->get(route('employees.timeline', ['employee' => $employee, 'category' => 'pendidikan']))
            ->assertSee('Lulus S1 Agronomi')
            ->assertDontSee('Pengangkatan sebagai CPNS');

        $this->get(route('employees.timeline', ['employee' => $employee, 'year' => 1996]))
            ->assertSee('Pengangkatan sebagai PNS')
            ->assertDontSee('Lulus S1 Agronomi');

        $this->get(route('employees.timeline', ['employee' => $employee, 'year' => 2001]))
            ->assertSee('Tidak ada peristiwa untuk filter ini');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $employee = $this->employee();

        $this->get(route('employees.timeline', ['employee' => $employee, 'category' => 'ngawur']))->assertSessionHasErrors('category');
        $this->get(route('employees.timeline', ['employee' => $employee, 'order' => 'sideways']))->assertSessionHasErrors('order');
        $this->get(route('employees.timeline', ['employee' => $employee, 'year' => 'abc']))->assertSessionHasErrors('year');
    }

    public function test_empty_state_for_employee_without_events(): void
    {
        $employee = Employee::create(['nip' => '199001012015011009', 'full_name' => 'Tanpa Data']);

        $this->get(route('employees.timeline', $employee))->assertOk()->assertSee('Belum ada peristiwa');
    }

    public function test_guest_and_unknown_employee(): void
    {
        $employee = $this->employee();

        $this->get('/pegawai/99999/timeline')->assertNotFound();

        Auth::logout();
        $this->get(route('employees.timeline', $employee))->assertRedirect('/login');
    }

    public function test_profile_links_to_timeline_and_opens_history_tab_from_query(): void
    {
        $employee = $this->employee();

        $this->get(route('employees.show', $employee))->assertSee(route('employees.timeline', $employee), false);
        $this->get(route('employees.show', ['employee' => $employee, 'tab' => 'riwayat']))
            ->assertSee("tab: 'riwayat'", false);
    }
}
