<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\KgbMonitoringService;
use App\Services\KgbScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KgbMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-29 09:00:00'));
    }

    private function emp(array $override = []): Employee
    {
        return Employee::factory()->create(array_merge(
            ['employment_type' => 'PNS', 'employment_status' => 'aktif', 'pns_tmt' => '2018-03-01'], $override
        ));
    }

    private function rec(Employee $e, string $planned, KgbStatus $status = KgbStatus::Upcoming, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
            'planned_tmt' => $planned, 'status' => $status->value,
        ], $override));
    }

    private function login(): self
    {
        return $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_redirected(): void
    {
        $e = $this->emp();

        $this->get(route('kgb.index'))->assertRedirect(route('login'));
        $this->post(route('employees.kgb.schedule.store', $e), [])->assertRedirect(route('login'));
    }

    public function test_index_opens_with_empty_state_and_sidebar_link(): void
    {
        $this->login()->get(route('kgb.index'))
            ->assertOk()
            ->assertSee('Belum ada jadwal KGB')
            ->assertSee(route('kgb.index'), false);
    }

    public function test_schedules_are_listed_by_date_with_markers_and_cancelled_are_hidden(): void
    {
        $a = $this->emp(['full_name' => 'Pegawai Maret']);
        $b = $this->emp(['full_name' => 'Pegawai Januari']);
        $c = $this->emp(['full_name' => 'Pegawai Batal']);
        $this->rec($a, '2027-03-01');
        $this->rec($b, '2027-01-01', KgbStatus::Upcoming, ['verified_at' => now()]);
        $this->rec($c, '2027-02-01', KgbStatus::Dibatalkan);

        $this->login()->get(route('kgb.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pegawai Januari', 'Pegawai Maret'])
            ->assertSee('Terverifikasi')
            ->assertDontSee('Pegawai Batal');
    }

    public function test_filters_by_month_year_status_and_search(): void
    {
        $a = $this->emp(['full_name' => 'Pegawai Alfa']);
        $b = $this->emp(['full_name' => 'Pegawai Beta']);
        $c = $this->emp(['full_name' => 'Pegawai Gama']);
        $this->rec($a, '2027-03-01');
        $this->rec($b, '2027-06-01', KgbStatus::DalamProses);
        $this->rec($c, '2028-03-01');

        $this->login();
        $this->get(route('kgb.index', ['month' => 3, 'year' => 2027]))
            ->assertSee('Pegawai Alfa')->assertDontSee('Pegawai Beta')->assertDontSee('Pegawai Gama');
        $this->get(route('kgb.index', ['status' => 'dalam_proses']))
            ->assertSee('Pegawai Beta')->assertDontSee('Pegawai Alfa');
        $this->get(route('kgb.index', ['q' => 'Gama']))
            ->assertSee('Pegawai Gama')->assertDontSee('Pegawai Alfa');
    }

    public function test_filters_by_department(): void
    {
        $dep = Department::forceCreate(['name' => 'Jurusan Uji']); // sesuaikan bila ada kolom wajib lain
        $a = $this->emp(['full_name' => 'Pegawai Dalam', 'department_id' => $dep->id]);
        $b = $this->emp(['full_name' => 'Pegawai Luar']);
        $this->rec($a, '2027-03-01');
        $this->rec($b, '2027-03-01');

        $this->login()->get(route('kgb.index', ['department' => $dep->id]))
            ->assertSee('Pegawai Dalam')->assertDontSee('Pegawai Luar');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->login();

        $this->get(route('kgb.index', ['month' => 13]))->assertSessionHasErrors('month');
        $this->get(route('kgb.index', ['status' => 'ngawur']))->assertSessionHasErrors('status');
        $this->get(route('kgb.index', ['tab' => 'lain']))->assertSessionHasErrors('tab');
    }

    public function test_overdue_marker_only_for_open_schedules_in_the_past(): void
    {
        $open = $this->emp(['full_name' => 'Pegawai Terlambat']);
        $done = $this->emp(['full_name' => 'Pegawai Selesai']);
        $postponed = $this->emp(['full_name' => 'Pegawai Ditunda']);
        $r1 = $this->rec($open, '2026-03-01', KgbStatus::DalamProses);
        $r2 = $this->rec($done, '2026-03-01', KgbStatus::Selesai, ['effective_tmt' => '2026-03-01']);
        $r3 = $this->rec($postponed, '2026-03-01', KgbStatus::Ditunda);

        $this->assertTrue($r1->isOverdue());
        $this->assertFalse($r2->isOverdue());
        $this->assertFalse($r3->isOverdue());
        $this->assertFalse($this->rec($open, '2027-03-01')->isOverdue());

        $this->login()->get(route('kgb.index', ['q' => 'Pegawai Terlambat']))->assertSee('Terlambat administrasi');
        $this->get(route('kgb.index', ['q' => 'Pegawai Selesai']))->assertDontSee('Terlambat administrasi');
    }

    public function test_summary_counts_come_from_the_database(): void
    {
        $a = $this->emp();
        $b = $this->emp();
        $c = $this->emp();
        $this->emp(); // belum punya catatan
        $this->rec($a, '2026-03-01');                                                   // terbuka, terlambat
        $this->rec($b, '2027-03-01', KgbStatus::Upcoming, ['verified_at' => now()]);    // terbuka, terverifikasi
        $this->rec($c, '2026-01-01', KgbStatus::Selesai, ['effective_tmt' => '2026-01-01']);

        $s = app(KgbMonitoringService::class)->summary();

        $this->assertSame(2, $s['open']);
        $this->assertSame(1, $s['verified']);
        $this->assertSame(1, $s['overdue']);
        $this->assertSame(1, $s['queue']);
    }

    public function test_queue_lists_only_active_non_pppk_employees_without_kgb_records(): void
    {
        $this->emp(['full_name' => 'Antre Satu']);
        $this->emp(['full_name' => 'Antre Batal'])->kgbRecords()->create([
            'basis_type' => 'manual', 'cycle_years' => 2, 'planned_tmt' => '2027-03-01', 'status' => KgbStatus::Dibatalkan->value,
        ]);
        $this->rec($this->emp(['full_name' => 'Sudah Ada']), '2027-03-01');
        $this->emp(['full_name' => 'Pegawai PPPK', 'employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->emp(['full_name' => 'Sudah Pensiun', 'employment_status' => 'pensiun']);

        $this->login()->get(route('kgb.index', ['tab' => 'perlu_data']))
            ->assertOk()
            ->assertSee('Antre Satu')
            ->assertSee('Antre Batal')
            ->assertSee('perkiraan, belum terverifikasi')
            ->assertDontSee('Sudah Ada')
            ->assertDontSee('Pegawai PPPK')
            ->assertDontSee('Sudah Pensiun');
    }

    public function test_queue_is_sorted_by_estimate_and_missing_tmt_goes_last_and_nothing_is_saved(): void
    {
        $this->emp(['full_name' => 'Antre Jauh', 'pns_tmt' => '2020-09-01']);   // 2028-09-01
        $this->emp(['full_name' => 'Antre Dekat', 'pns_tmt' => '2019-02-01']);  // 2027-02-01
        $this->emp(['full_name' => 'Antre Kosong', 'pns_tmt' => null]);

        $this->login()->get(route('kgb.index', ['tab' => 'perlu_data']))
            ->assertSeeInOrder(['Antre Dekat', 'Antre Jauh', 'Antre Kosong'])
            ->assertSee('TMT PNS belum diisi');

        $this->assertSame(0, KgbRecord::count()); // perkiraan tidak pernah disimpan
    }

    public function test_queue_can_be_filtered_by_estimated_year(): void
    {
        $this->emp(['full_name' => 'Antre Dua Tujuh', 'pns_tmt' => '2019-02-01']);  // 2027
        $this->emp(['full_name' => 'Antre Dua Delapan', 'pns_tmt' => '2020-09-01']); // 2028

        $this->login()->get(route('kgb.index', ['tab' => 'perlu_data', 'year' => 2028]))
            ->assertSee('Antre Dua Delapan')->assertDontSee('Antre Dua Tujuh');
    }

    public function test_estimate_next_follows_tmt_pns_and_cycle_setting(): void
    {
        $svc = app(KgbScheduleService::class);
        $today = CarbonImmutable::parse('2026-12-29');

        $this->assertSame('2028-03-01', $svc->estimateNext($this->emp(['pns_tmt' => '2018-03-01']), $today)->toDateString());
        $this->assertSame('2027-01-01', $svc->estimateNext($this->emp(['pns_tmt' => '2025-01-01']), $today)->toDateString());
        $this->assertSame('2027-12-29', $svc->estimateNext($this->emp(['pns_tmt' => '2025-12-29']), $today)->toDateString());
        $this->assertNull($svc->estimateNext($this->emp(['pns_tmt' => null]), $today));
    }

    public function test_manual_form_creates_an_open_manual_schedule_and_removes_employee_from_queue(): void
    {
        $e = $this->emp(['full_name' => 'Pegawai Form']);

        $this->login()->post(route('employees.kgb.schedule.store', $e), [
            'planned_tmt' => '2027-03-01', 'note' => 'dari arsip', 'verified' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('employees.kgb.show', $e));

        $rec = KgbRecord::firstOrFail();
        $this->assertSame('manual', $rec->basis_type);
        $this->assertSame(KgbStatus::Upcoming, $rec->status);
        $this->assertSame('2027-03-01', $rec->planned_tmt->toDateString());
        $this->assertNotNull($rec->verified_at);
        $this->assertStringContainsString('dari arsip', $rec->notes);
        $this->assertNull($rec->effective_tmt);

        $this->get(route('kgb.index', ['tab' => 'perlu_data']))->assertDontSee('Pegawai Form');
        $this->get(route('kgb.index'))->assertSee('Pegawai Form');
    }

    public function test_manual_form_rejects_pppk_conflicts_and_bad_dates(): void
    {
        $pppk = $this->emp(['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->login()->post(route('employees.kgb.schedule.store', $pppk), ['planned_tmt' => '2027-03-01'])
            ->assertSessionHasErrors('planned_tmt');

        $e = $this->emp();
        $this->rec($e, '2026-03-01', KgbStatus::DalamProses);
        $this->post(route('employees.kgb.schedule.store', $e), ['planned_tmt' => '2027-03-01'])
            ->assertSessionHasErrors('planned_tmt');

        $f = $this->emp(['pns_tmt' => '2018-03-01']);
        $this->post(route('employees.kgb.schedule.store', $f), ['planned_tmt' => '2017-01-01'])
            ->assertSessionHasErrors('planned_tmt');
        $this->post(route('employees.kgb.schedule.store', $f), ['planned_tmt' => ''])
            ->assertSessionHasErrors('planned_tmt');

        $this->assertSame(1, KgbRecord::count());
    }

    public function test_manual_form_is_idempotent_for_the_same_date(): void
    {
        $e = $this->emp();
        $this->login();

        $this->post(route('employees.kgb.schedule.store', $e), ['planned_tmt' => '2027-03-01']);
        $this->post(route('employees.kgb.schedule.store', $e), ['planned_tmt' => '2027-03-01', 'verified' => '1']);

        $this->assertSame(1, KgbRecord::count());
        $this->assertNotNull(KgbRecord::firstOrFail()->verified_at);
    }

    public function test_employee_kgb_page_shows_the_form_only_when_no_open_schedule_exists(): void
    {
        $e = $this->emp();
        $this->login()->get(route('employees.kgb.show', $e))->assertSee('Catat jadwal KGB berikutnya');

        $this->rec($e, '2027-03-01');
        $this->get(route('employees.kgb.show', $e))->assertDontSee('Catat jadwal KGB berikutnya');

        $pppk = $this->emp(['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->get(route('employees.kgb.show', $pppk))->assertDontSee('Catat jadwal KGB berikutnya');
    }
}
