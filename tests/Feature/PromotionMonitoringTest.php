<?php

namespace Tests\Feature;

use App\Enums\PromotionStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeRankHistory;
use App\Models\PromotionRecord;
use App\Models\User;
use App\Services\PromotionMonitoringService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00'));
    }

    private function emp(array $override = []): Employee
    {
        $e = Employee::factory()->create(array_merge([
            'employment_type' => 'PNS', 'employment_status' => 'aktif', 'pns_tmt' => '2018-03-01',
            'cpns_tmt' => '2017-03-01', 'grade' => 'III/a', 'rank_name' => 'Penata Muda',
        ], $override));
        $e->rankHistories()->get()->each->delete(); // mulai tanpa riwayat

        return $e;
    }

    private function rank(Employee $e, string $grade, string $tmt, string $origin = 'kenaikan_pangkat'): EmployeeRankHistory
    {
        return EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Pangkat '.$grade, 'grade' => $grade,
            'effective_tmt' => $tmt, 'origin' => $origin,
        ]);
    }

    private function plan(Employee $e, string $planned, PromotionStatus $status = PromotionStatus::Direncanakan): PromotionRecord
    {
        return PromotionRecord::create(['employee_id' => $e->id, 'planned_tmt' => $planned, 'status' => $status->value]);
    }

    private function login(): self
    {
        return $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_redirected(): void
    {
        $e = $this->emp();

        $this->get(route('promotions.index'))->assertRedirect(route('login'));
        $this->get(route('employees.promotion.show', $e))->assertRedirect(route('login'));
        $this->post(route('employees.promotion.store', $e), [])->assertRedirect(route('login'));
    }

    public function test_index_lists_active_non_pppk_employees_with_facts(): void
    {
        $e = $this->emp(['full_name' => 'Pegawai Aktif']);
        $this->rank($e, 'III/a', '2022-06-01');
        $this->emp(['full_name' => 'Pegawai PPPK', 'employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->emp(['full_name' => 'Pegawai Pensiun', 'employment_status' => 'pensiun']);

        $this->login()->get(route('promotions.index'))
            ->assertOk()
            ->assertSee('Pegawai Aktif')
            ->assertSee('01-06-2022')
            ->assertSee('4 tahun 6 bulan')
            ->assertDontSee('Pegawai PPPK')
            ->assertDontSee('Pegawai Pensiun');
    }

    public function test_future_dated_rank_history_is_ignored_for_last_tmt(): void
    {
        $e = $this->emp();
        $this->rank($e, 'III/a', '2022-06-01');
        $this->rank($e, 'III/b', '2030-01-01'); // belum berlaku

        $facts = app(PromotionMonitoringService::class)->facts($e);

        $this->assertSame('2022-06-01', $facts['last_tmt']->toDateString());
        $this->assertSame('III/a', $facts['grade']);
    }

    public function test_last_tmt_falls_back_to_master_data_without_history(): void
    {
        $e = $this->emp(['rank_tmt' => '2020-04-01']);

        $facts = app(PromotionMonitoringService::class)->facts($e);

        $this->assertSame('2020-04-01', $facts['last_tmt']->toDateString());
    }

    public function test_longest_in_rank_comes_first_and_missing_tmt_last(): void
    {
        $a = $this->emp(['full_name' => 'Pegawai Baru Naik']);
        $b = $this->emp(['full_name' => 'Pegawai Lama']);
        $this->emp(['full_name' => 'Pegawai Tanpa TMT']);
        $this->rank($a, 'III/b', '2025-04-01');
        $this->rank($b, 'III/a', '2018-03-01', 'awal');

        $this->login()->get(route('promotions.index'))
            ->assertSeeInOrder(['Pegawai Lama', 'Pegawai Baru Naik', 'Pegawai Tanpa TMT']);
    }

    public function test_duration_helper(): void
    {
        $svc = app(PromotionMonitoringService::class);
        $to = CarbonImmutable::parse('2026-12-30');

        $this->assertSame('4 tahun 6 bulan', $svc->duration(CarbonImmutable::parse('2022-06-01'), $to));
        $this->assertSame('2 tahun', $svc->duration(CarbonImmutable::parse('2024-12-30'), $to));
        $this->assertSame('3 bulan', $svc->duration(CarbonImmutable::parse('2026-09-30'), $to));
        $this->assertNull($svc->duration(CarbonImmutable::parse('2030-01-01'), $to));
        $this->assertNull($svc->duration(null, $to));
    }

    public function test_filters_by_search_grade_and_plan(): void
    {
        $a = $this->emp(['full_name' => 'Pegawai Alfa', 'grade' => 'III/a']);
        $b = $this->emp(['full_name' => 'Pegawai Beta', 'grade' => 'III/b']);
        $c = $this->emp(['full_name' => 'Pegawai Gama', 'grade' => 'III/b']);
        $this->plan($b, '2027-04-01');
        $this->plan($c, '2027-10-01', PromotionStatus::Diproses);

        $this->login();
        $this->get(route('promotions.index', ['q' => 'Alfa']))->assertSee('Pegawai Alfa')->assertDontSee('Pegawai Beta');
        $this->get(route('promotions.index', ['grade' => 'iii/B']))
            ->assertSee('Pegawai Beta')->assertSee('Pegawai Gama')->assertDontSee('Pegawai Alfa');
        $this->get(route('promotions.index', ['plan' => 'belum_ada']))
            ->assertSee('Pegawai Alfa')->assertDontSee('Pegawai Beta')->assertDontSee('Pegawai Gama');
        $this->get(route('promotions.index', ['plan' => 'diproses']))
            ->assertSee('Pegawai Gama')->assertDontSee('Pegawai Beta');
    }

    public function test_filters_by_planned_month_year_and_department(): void
    {
        $dep = Department::forceCreate(['name' => 'Jurusan Uji']); // sesuaikan bila ada kolom wajib lain
        $a = $this->emp(['full_name' => 'Pegawai April', 'department_id' => $dep->id]);
        $b = $this->emp(['full_name' => 'Pegawai Oktober']);
        $this->plan($a, '2027-04-01');
        $this->plan($b, '2027-10-01');

        $this->login();
        $this->get(route('promotions.index', ['month' => 4, 'year' => 2027]))
            ->assertSee('Pegawai April')->assertDontSee('Pegawai Oktober');
        $this->get(route('promotions.index', ['department' => $dep->id]))
            ->assertSee('Pegawai April')->assertDontSee('Pegawai Oktober');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->login();

        $this->get(route('promotions.index', ['plan' => 'ngawur']))->assertSessionHasErrors('plan');
        $this->get(route('promotions.index', ['month' => 13]))->assertSessionHasErrors('month');
    }

    public function test_summary_counts_come_from_the_database(): void
    {
        $a = $this->emp();
        $b = $this->emp();
        $this->emp();
        $this->emp(['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->plan($a, '2027-04-01');
        $this->plan($b, '2027-04-01', PromotionStatus::Dibatalkan);

        $s = app(PromotionMonitoringService::class)->summary();

        $this->assertSame(3, $s['total']);
        $this->assertSame(1, $s['with_plan']);
        $this->assertSame(2, $s['without_plan']);
    }

    public function test_plan_is_saved_with_rank_snapshot_and_changes_nothing_else(): void
    {
        $e = $this->emp();
        $this->rank($e, 'III/a', '2022-06-01');
        $historyCount = EmployeeRankHistory::count();
        $eventCount = EmployeeCareerEvent::count();

        $this->login()->post(route('employees.promotion.store', $e), [
            'planned_tmt' => '2027-04-01', 'target_grade' => ' iii / b ', 'target_rank_name' => 'Penata Muda Tk. I', 'notes' => 'rencana awal',
        ])->assertSessionHasNoErrors()->assertRedirect(route('employees.promotion.show', $e));

        $p = PromotionRecord::firstOrFail();
        $this->assertSame(PromotionStatus::Direncanakan, $p->status);
        $this->assertSame('2027-04-01', $p->planned_tmt->toDateString());
        $this->assertSame('III/a', $p->old_grade);
        $this->assertSame('III/b', $p->new_grade);
        $this->assertNull($p->effective_tmt);
        $this->assertNull($p->sk_number);

        // Belum ada perubahan pangkat, riwayat, atau timeline.
        $this->assertSame($historyCount, EmployeeRankHistory::count());
        $this->assertSame($eventCount, EmployeeCareerEvent::count());
        $this->assertSame('III/a', $e->fresh()->grade);
    }

    public function test_plan_needs_a_date_after_the_last_rank_tmt(): void
    {
        $e = $this->emp();
        $this->rank($e, 'III/a', '2022-06-01');
        $this->login();

        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2022-06-01'])->assertSessionHasErrors('planned_tmt');
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2021-01-01'])->assertSessionHasErrors('planned_tmt');
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => ''])->assertSessionHasErrors('planned_tmt');

        $this->assertSame(0, PromotionRecord::count());
    }

    public function test_only_one_open_plan_per_employee_but_closed_ones_do_not_block(): void
    {
        $e = $this->emp();
        $this->rank($e, 'III/a', '2022-06-01');
        $this->login();

        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2027-04-01'])->assertSessionHasNoErrors();
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2027-10-01'])->assertSessionHasErrors('planned_tmt');
        $this->assertSame(1, PromotionRecord::count());

        PromotionRecord::query()->update(['status' => PromotionStatus::Dibatalkan->value]);
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2027-10-01'])->assertSessionHasNoErrors();

        PromotionRecord::whereDate('planned_tmt', '2027-10-01')->update(['status' => PromotionStatus::Selesai->value]);
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2028-04-01'])->assertSessionHasNoErrors();

        $this->assertSame(3, PromotionRecord::count());
    }

    public function test_pppk_and_bad_grade_format_are_rejected(): void
    {
        $pppk = $this->emp(['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $e = $this->emp();
        $this->login();

        $this->post(route('employees.promotion.store', $pppk), ['planned_tmt' => '2027-04-01'])->assertSessionHasErrors('planned_tmt');
        $this->post(route('employees.promotion.store', $e), ['planned_tmt' => '2027-04-01', 'target_grade' => 'V/a'])->assertSessionHasErrors('target_grade');

        $this->assertSame(0, PromotionRecord::count());
    }

    public function test_pages_do_not_claim_eligibility(): void
    {
        $e = $this->emp(['full_name' => 'Pegawai Netral']);
        $this->rank($e, 'III/a', '2010-01-01', 'awal'); // sangat lama di pangkat
        $this->login();

        $this->get(route('promotions.index'))
            ->assertOk()
            ->assertSee('tidak menyimpulkan kelayakan')
            ->assertDontSee('Memenuhi syarat')
            ->assertDontSee('Layak');
        $this->get(route('employees.promotion.show', $e))->assertOk()->assertDontSee('Memenuhi syarat');
    }

    public function test_employee_page_shows_facts_history_plans_and_form_rules(): void
    {
        $e = $this->emp(['full_name' => 'Pegawai Halaman']);
        $this->rank($e, 'III/a', '2018-03-01', 'awal');
        $this->rank($e, 'III/b', '2022-06-01');
        $this->login();

        $this->get(route('employees.promotion.show', $e))
            ->assertOk()
            ->assertSee('Catat rencana kenaikan pangkat')
            ->assertSee('III/b')
            ->assertSee('01-06-2022')
            ->assertSeeInOrder(['III/b', 'III/a']); // riwayat terbaru dulu

        $this->plan($e, '2027-04-01');
        $this->get(route('employees.promotion.show', $e))
            ->assertDontSee('Catat rencana kenaikan pangkat')
            ->assertSee('Sudah ada rencana yang masih berjalan');

        $pppk = $this->emp(['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->get(route('employees.promotion.show', $pppk))->assertSee('PPPK tidak dicatat');
    }

    public function test_sidebar_links_to_the_promotion_page(): void
    {
        $this->login()->get(route('employees.index'))->assertSee(route('promotions.index'), false);
    }
}
