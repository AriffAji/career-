<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\KgbRecord;
use App\Services\KgbRankResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KgbRankResolverTest extends TestCase
{
    use RefreshDatabase;

    private KgbRankResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(KgbRankResolver::class);
    }

    private function employee(): Employee
    {
        $e = Employee::factory()->create(['employment_type' => 'PNS', 'pns_tmt' => '2018-03-01']);
        $e->rankHistories()->get()->each->delete(); // mulai tanpa riwayat

        return $e;
    }

    private function history(Employee $e, string $grade, string $tmt, string $origin = 'kenaikan_pangkat'): EmployeeRankHistory
    {
        return EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Pangkat '.$grade, 'grade' => $grade,
            'effective_tmt' => $tmt, 'origin' => $origin,
        ]);
    }

    private function on(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    public function test_uses_rank_in_force_on_effective_date_not_current_rank(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2023-04-01');
        $this->history($e, 'IV/a', '2027-10-01');
        $e->update(['grade' => 'IV/a']); // pangkat terkini di data induk

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertSame('III/b', $r->grade);
        $this->assertSame('Pangkat III/b', $r->rankName);
        $this->assertCount(1, $r->ignoredLater);
        $this->assertSame('IV/a', $r->ignoredLater->first()->grade);
        $this->assertFalse($r->changedInWindow());
        $this->assertFalse($r->needsVerification);
    }

    public function test_rank_change_inside_window_is_flagged_but_rank_in_force_is_used(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2025-04-01');

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertSame('III/b', $r->grade);
        $this->assertTrue($r->changedInWindow());
        $this->assertSame('III/b', $r->changesInWindow->first()->grade);
        $this->assertStringContainsString('Periksa golongan', implode(' ', $r->notes()));
    }

    public function test_rank_change_after_effective_date_is_not_used_and_not_flagged(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2026-04-01');

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertSame('III/a', $r->grade);
        $this->assertFalse($r->changedInWindow());
        $this->assertCount(1, $r->ignoredLater);
    }

    public function test_rank_change_on_the_same_day_applies_and_is_flagged(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2026-03-01');

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertSame('III/b', $r->grade);
        $this->assertTrue($r->changedInWindow());
    }

    public function test_window_boundary_is_inclusive_and_older_changes_are_not_flagged(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2024-03-01'); // tepat dua tahun sebelumnya

        $this->assertTrue($this->resolver->resolve($e, $this->on('2026-03-01'))->changedInWindow());

        $f = $this->employee();
        $this->history($f, 'III/a', '2018-03-01', 'awal');
        $this->history($f, 'III/b', '2024-02-29'); // sehari sebelum jendela

        $r = $this->resolver->resolve($f, $this->on('2026-03-01'));
        $this->assertFalse($r->changedInWindow());
        $this->assertSame('III/b', $r->grade);
    }

    public function test_first_history_is_baseline_and_never_counts_as_a_change(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2025-06-01', 'awal');

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertSame('III/a', $r->grade);
        $this->assertFalse($r->changedInWindow());
    }

    public function test_employee_without_rank_history_needs_manual_verification(): void
    {
        $e = $this->employee();
        $e->update(['grade' => 'III/c']); // data induk tidak dipakai sebagai pengganti

        $r = $this->resolver->resolve($e, $this->on('2026-03-01'));

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->grade);
        $this->assertStringContainsString('Belum ada riwayat pangkat', $r->reason);
    }

    public function test_effective_date_before_earliest_history_needs_manual_verification(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2020-03-01', 'awal');

        $r = $this->resolver->resolve($e, $this->on('2019-03-01'));

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->grade);
        $this->assertStringContainsString('lebih baru dari tanggal efektif', $r->reason);
    }

    public function test_later_entry_wins_when_two_histories_share_the_same_tmt(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2023-04-01');
        $this->history($e, 'III/c', '2023-04-01', 'koreksi');

        $this->assertSame('III/c', $this->resolver->resolve($e, $this->on('2026-03-01'))->grade);
    }

    public function test_window_is_configurable_and_invalid_value_falls_back(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2023-09-01'); // 2,5 tahun sebelum 2026-03-01

        $this->assertSame(2, $this->resolver->windowYears());
        $this->assertFalse($this->resolver->resolve($e, $this->on('2026-03-01'))->changedInWindow());

        ApplicationSetting::setValue('kgb.rank_window_years', 3);
        $this->assertSame(3, $this->resolver->windowYears());
        $this->assertTrue($this->resolver->resolve($e, $this->on('2026-03-01'))->changedInWindow());

        ApplicationSetting::setValue('kgb.rank_window_years', 0);
        $this->assertSame(2, $this->resolver->windowYears());
    }

    private function record(Employee $e, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id, 'basis_type' => 'kgb_sebelumnya', 'cycle_years' => 2,
            'planned_tmt' => '2026-03-01', 'status' => KgbStatus::Upcoming->value,
        ], $override));
    }

    public function test_snapshot_is_written_to_the_kgb_record(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2025-04-01');
        $r = $this->record($e);

        $resolution = $this->resolver->applySnapshot($r);

        $r->refresh();
        $this->assertSame('III/b', $r->grade_used);
        $this->assertSame('Pangkat III/b', $r->rank_name_used);
        $this->assertTrue($resolution->changedInWindow());
        $this->assertNull($r->service_years_used); // masa kerja belum dihitung (menunggu aturan)
        $this->assertNull($r->old_salary);
    }

    public function test_snapshot_uses_effective_tmt_when_present(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/c', '2026-04-01');
        $r = $this->record($e, ['planned_tmt' => '2026-03-01', 'effective_tmt' => '2026-05-01']);

        $this->resolver->applySnapshot($r);

        $this->assertSame('III/c', $r->fresh()->grade_used);
    }

    public function test_finished_kgb_snapshot_is_never_overwritten(): void
    {
        $e = $this->employee();
        $this->history($e, 'III/a', '2018-03-01', 'awal');
        $this->history($e, 'III/b', '2025-04-01');
        $r = $this->record($e, [
            'status' => KgbStatus::Selesai->value, 'effective_tmt' => '2026-03-01',
            'rank_name_used' => 'Pangkat Lama', 'grade_used' => 'III/a',
        ]);

        $this->resolver->applySnapshot($r);

        $r->refresh();
        $this->assertSame('III/a', $r->grade_used);
        $this->assertSame('Pangkat Lama', $r->rank_name_used);
    }

    public function test_snapshot_keeps_old_value_when_rank_cannot_be_determined(): void
    {
        $e = $this->employee(); // tanpa riwayat pangkat
        $r = $this->record($e, ['grade_used' => 'III/a', 'rank_name_used' => 'Pangkat Lama']);

        $resolution = $this->resolver->applySnapshot($r);

        $this->assertTrue($resolution->needsVerification);
        $this->assertSame('III/a', $r->fresh()->grade_used);
    }
}
