<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\KgbPostponement;
use App\Models\KgbRecord;
use App\Services\KgbScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KgbScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private KgbScheduleService $svc;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(KgbScheduleService::class);
        $this->today = CarbonImmutable::parse('2026-12-22');
    }

    private function employee(array $override = []): Employee
    {
        return Employee::factory()->create(array_merge(['employment_type' => 'PNS', 'pns_tmt' => '2018-03-01'], $override));
    }

    private function record(Employee $e, string $planned, KgbStatus $status, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id,
            'basis_type' => 'kgb_sebelumnya',
            'cycle_years' => 2,
            'planned_tmt' => $planned,
            'status' => $status->value,
        ], $override));
    }

    private function postpone(Employee $e, KgbRecord $r, string $to): KgbPostponement
    {
        return KgbPostponement::create([
            'employee_id' => $e->id, 'kgb_record_id' => $r->id,
            'original_tmt' => $r->planned_tmt->toDateString(), 'postponed_tmt' => $to,
        ]);
    }

    private function dates(array $series): array
    {
        return array_map(fn ($d) => $d->toDateString(), $series);
    }

    public function test_series_matches_the_simulation_in_the_spec(): void
    {
        $this->assertSame(
            ['2020-03-01', '2022-03-01', '2024-03-01', '2026-03-01'],
            $this->dates($this->svc->series(CarbonImmutable::parse('2018-03-01'), 4, 2))
        );
        // Setelah penundaan ke 2027: 2029, 2031. Setelah penundaan ke 2030: 2032, 2034.
        $this->assertSame(['2029-03-01', '2031-03-01'], $this->dates($this->svc->series(CarbonImmutable::parse('2027-03-01'), 2, 2)));
        $this->assertSame(['2032-03-01', '2034-03-01'], $this->dates($this->svc->series(CarbonImmutable::parse('2030-03-01'), 2, 2)));
    }

    public function test_leap_day_does_not_drift(): void
    {
        $this->assertSame(
            ['2022-02-28', '2024-02-29'],
            $this->dates($this->svc->series(CarbonImmutable::parse('2020-02-29'), 2, 1 + 1))
        );
    }

    public function test_new_employee_without_history_starts_from_tmt_pns(): void
    {
        $e = $this->employee(['pns_tmt' => '2025-03-01']);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertSame('2027-03-01', $r->date->toDateString());
        $this->assertSame('tmt_pns', $r->basis);
        $this->assertFalse($r->needsVerification);
    }

    public function test_old_tmt_pns_without_history_needs_manual_verification(): void
    {
        $e = $this->employee(['pns_tmt' => '2010-03-01']);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertTrue($r->needsVerification);
        $this->assertSame('2012-03-01', $r->date->toDateString());
        $this->assertStringContainsString('Belum ada riwayat KGB', $r->reason);
        $this->assertNull($this->svc->ensureNextRecord($e, $this->today));
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_missing_tmt_pns_needs_manual_verification(): void
    {
        $e = $this->employee(['pns_tmt' => null]);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->date);
        $this->assertStringContainsString('TMT PNS belum diisi', $r->reason);
    }

    public function test_pppk_is_not_calculated_automatically(): void
    {
        $e = $this->employee(['employment_type' => 'PPPK', 'pns_tmt' => null]);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertTrue($r->needsVerification);
        $this->assertStringContainsString('PPPK', $r->reason);
    }

    public function test_normal_history_next_schedule_follows_last_effective_tmt(): void
    {
        $e = $this->employee();
        foreach (['2020-03-01', '2022-03-01', '2024-03-01'] as $d) {
            $this->record($e, $d, KgbStatus::Selesai, ['effective_tmt' => $d]);
        }

        $r = $this->svc->calculate($e, CarbonImmutable::parse('2025-06-01'));

        $this->assertSame('2026-03-01', $r->date->toDateString());
        $this->assertSame('kgb_sebelumnya', $r->basis);
        $this->assertFalse($r->overdue);
    }

    public function test_postponed_one_year_then_cycle_continues_from_new_tmt(): void
    {
        $e = $this->employee();
        $r2026 = $this->record($e, '2026-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r2026, '2027-03-01');

        $afterPostpone = $this->svc->calculate($e, $this->today);
        $this->assertSame('2027-03-01', $afterPostpone->date->toDateString());
        $this->assertSame('penundaan', $afterPostpone->basis);

        $this->record($e, '2027-03-01', KgbStatus::Selesai, ['basis_type' => 'penundaan', 'effective_tmt' => '2027-03-01']);

        $next = $this->svc->calculate($e, $this->today);
        $this->assertSame('2029-03-01', $next->date->toDateString());
    }

    public function test_postponed_two_years(): void
    {
        $e = $this->employee();
        $r2026 = $this->record($e, '2026-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r2026, '2028-03-01');

        $this->assertSame('2028-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());

        $this->record($e, '2028-03-01', KgbStatus::Selesai, ['basis_type' => 'penundaan', 'effective_tmt' => '2028-03-01']);
        $this->assertSame('2030-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());
    }

    public function test_repeated_postponements_never_return_to_tmt_pns(): void
    {
        $e = $this->employee();
        $r2026 = $this->record($e, '2026-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r2026, '2027-03-01');
        $this->record($e, '2027-03-01', KgbStatus::Selesai, ['basis_type' => 'penundaan', 'effective_tmt' => '2027-03-01']);

        $r2029 = $this->record($e, '2029-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r2029, '2030-03-01');
        $this->assertSame('2030-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());

        $this->record($e, '2030-03-01', KgbStatus::Selesai, ['basis_type' => 'penundaan', 'effective_tmt' => '2030-03-01']);
        $this->assertSame('2032-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());

        // Jadwal asli tidak pernah dihapus atau ditimpa.
        $this->assertSame('2026-03-01', $r2026->fresh()->planned_tmt->toDateString());
        $this->assertSame('2029-03-01', $r2029->fresh()->planned_tmt->toDateString());
    }

    public function test_latest_postponement_decision_wins(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r, '2027-03-01');
        $this->postpone($e, $r, '2028-03-01');

        $this->assertSame('2028-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());
        $this->assertSame(2, $r->postponements()->count());
    }

    public function test_postponed_status_without_postponement_record_needs_verification(): void
    {
        $e = $this->employee();
        $this->record($e, '2026-03-01', KgbStatus::Ditunda);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertTrue($r->needsVerification);
        $this->assertStringContainsString('belum ada catatan penundaan', $r->reason);
    }

    public function test_open_record_is_returned_and_not_duplicated(): void
    {
        $e = $this->employee();
        $open = $this->record($e, '2027-03-01', KgbStatus::DalamProses);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertSame('jadwal_berjalan', $r->basis);
        $this->assertSame($open->id, $r->openRecord->id);
        $this->assertFalse($r->overdue);
        $this->assertNull($this->svc->ensureNextRecord($e, $this->today));
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_open_record_in_the_past_is_flagged_as_administrative_delay(): void
    {
        $e = $this->employee();
        $this->record($e, '2025-03-01', KgbStatus::DalamProses);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertTrue($r->overdue);
        $this->assertFalse($r->needsVerification);
    }

    public function test_record_with_sk_but_not_finished_is_still_open(): void
    {
        $e = $this->employee();
        $this->record($e, '2026-03-01', KgbStatus::DalamProses, ['sk_number' => '123/SK/2026', 'sk_date' => '2026-02-01']);

        $r = $this->svc->calculate($e, $this->today);

        $this->assertSame('jadwal_berjalan', $r->basis);
        $this->assertNotNull($r->openRecord);
    }

    public function test_cancelled_records_are_ignored(): void
    {
        $e = $this->employee();
        $this->record($e, '2024-03-01', KgbStatus::Selesai, ['effective_tmt' => '2024-03-01']);
        $this->record($e, '2026-03-01', KgbStatus::Dibatalkan);

        $r = $this->svc->calculate($e, CarbonImmutable::parse('2025-06-01'));

        $this->assertSame('2026-03-01', $r->date->toDateString());
        $this->assertSame('kgb_sebelumnya', $r->basis);
    }

    public function test_finished_record_without_effective_tmt_needs_verification(): void
    {
        $e = $this->employee();
        $this->record($e, '2024-03-01', KgbStatus::Selesai);

        $this->assertTrue($this->svc->calculate($e, $this->today)->needsVerification);
    }

    public function test_ensure_next_record_creates_once_with_status_history(): void
    {
        $e = $this->employee(['pns_tmt' => '2025-03-01']);

        $created = $this->svc->ensureNextRecord($e, $this->today);
        $again = $this->svc->ensureNextRecord($e, $this->today);

        $this->assertNotNull($created);
        $this->assertNull($again);
        $this->assertSame(1, KgbRecord::where('employee_id', $e->id)->count());
        $this->assertSame('2027-03-01', $created->planned_tmt->toDateString());
        $this->assertSame('tmt_pns', $created->basis_type);
        $this->assertSame(2, $created->cycle_years);
        $this->assertSame(KgbStatus::Upcoming, $created->status);
        $this->assertCount(1, $created->statusHistories);
    }

    public function test_ensure_next_record_after_realized_kgb_links_previous_record(): void
    {
        $e = $this->employee();
        $prev = $this->record($e, '2024-03-01', KgbStatus::Selesai, ['effective_tmt' => '2024-03-01']);

        $created = $this->svc->ensureNextRecord($e, CarbonImmutable::parse('2025-06-01'));

        $this->assertSame($prev->id, $created->previous_record_id);
        $this->assertSame('2026-03-01', $created->planned_tmt->toDateString());
        $this->assertSame('kgb_sebelumnya', $created->basis_type);
    }

    public function test_ensure_next_record_does_not_create_for_postponement_yet(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01', KgbStatus::Ditunda);
        $this->postpone($e, $r, '2027-03-01');

        $this->assertNull($this->svc->ensureNextRecord($e, $this->today));
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_cycle_years_is_configurable_and_invalid_value_falls_back(): void
    {
        $this->assertSame(2, $this->svc->cycleYears());

        ApplicationSetting::setValue('kgb.cycle_years', 3);
        $this->assertSame(3, $this->svc->cycleYears());
        $e = $this->employee(['pns_tmt' => '2025-03-01']);
        $this->assertSame('2028-03-01', $this->svc->calculate($e, $this->today)->date->toDateString());

        ApplicationSetting::setValue('kgb.cycle_years', 0);
        $this->assertSame(2, $this->svc->cycleYears());
    }
}
