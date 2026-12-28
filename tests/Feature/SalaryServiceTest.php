<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\SalaryTable;
use App\Models\SalaryTableRow;
use App\Services\SalaryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryServiceTest extends TestCase
{
    use RefreshDatabase;

    private SalaryService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(SalaryService::class);
    }

    private function table(string $version, string $from, ?string $to = null, string $name = 'Tabel Uji'): SalaryTable
    {
        return SalaryTable::create(['name' => $name, 'version' => $version, 'effective_from' => $from, 'effective_to' => $to]);
    }

    private function row(SalaryTable $t, string $grade, int $years, string $amount): SalaryTableRow
    {
        return SalaryTableRow::create(['salary_table_id' => $t->id, 'grade' => $grade, 'service_years' => $years, 'amount' => $amount]);
    }

    private function on(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    public function test_finds_amount_in_the_table_effective_on_the_date(): void
    {
        $v1 = $this->table('v1', '2020-01-01', '2023-12-31');
        $v2 = $this->table('v2', '2024-01-01');
        $this->row($v1, 'III/a', 4, '1000000');
        $this->row($v2, 'III/a', 4, '1100000');

        $a = $this->svc->lookup('III/a', 4, $this->on('2023-12-31'));
        $b = $this->svc->lookup('III/a', 4, $this->on('2024-01-01'));

        $this->assertSame('1000000.00', $a->amount);
        $this->assertSame($v1->id, $a->table->id);
        $this->assertSame('1100000.00', $b->amount);
        $this->assertSame($v2->id, $b->table->id);
        $this->assertFalse($a->needsVerification);
    }

    public function test_open_ended_table_is_effective_for_future_dates(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');

        $this->assertSame('1100000.00', $this->svc->lookup('III/a', 4, $this->on('2035-06-01'))->amount);
    }

    public function test_no_table_means_manual_verification_and_no_invented_amount(): void
    {
        $r = $this->svc->lookup('III/a', 4, $this->on('2026-03-01'));

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->amount);
        $this->assertStringContainsString('Belum ada tabel gaji', $r->reason);
    }

    public function test_date_before_the_first_table_needs_verification(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');

        $this->assertTrue($this->svc->lookup('III/a', 4, $this->on('2023-06-01'))->needsVerification);
    }

    public function test_overlapping_tables_are_not_guessed(): void
    {
        $a = $this->table('v1', '2020-01-01');
        $b = $this->table('v2', '2024-01-01');
        $this->row($a, 'III/a', 4, '1000000');
        $this->row($b, 'III/a', 4, '1100000');

        $r = $this->svc->lookup('III/a', 4, $this->on('2026-03-01'));

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->amount);
        $this->assertStringContainsString('Lebih dari satu tabel gaji', $r->reason);
    }

    public function test_grade_spelling_is_normalised(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, ' iii / A ', 4, '1100000');

        $this->assertSame('III/a', SalaryTableRow::first()->grade);
        $this->assertSame('1100000.00', $this->svc->lookup('III/A', 4, $this->on('2026-03-01'))->amount);
        $this->assertSame('1100000.00', $this->svc->lookup('iii/a', 4, $this->on('2026-03-01'))->amount);
    }

    public function test_missing_row_needs_verification_in_exact_mode(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');
        $this->row($v, 'III/a', 8, '1200000');

        $r = $this->svc->lookup('III/a', 6, $this->on('2026-03-01'));

        $this->assertTrue($r->needsVerification);
        $this->assertNull($r->amount);
        $this->assertStringContainsString('Tidak ada nominal', $r->reason);
    }

    public function test_nearest_lower_mode_is_opt_in_and_flagged_as_approximated(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');
        $this->row($v, 'III/a', 8, '1200000');

        ApplicationSetting::setValue('salary.lookup_mode', 'nearest_lower');
        $r = $this->svc->lookup('III/a', 6, $this->on('2026-03-01'));

        $this->assertFalse($r->needsVerification);
        $this->assertTrue($r->approximated);
        $this->assertSame('1100000.00', $r->amount);
        $this->assertSame(4, $r->row->service_years);

        // Masa kerja di bawah baris terendah tetap tidak ditebak.
        $this->assertTrue($this->svc->lookup('III/a', 2, $this->on('2026-03-01'))->needsVerification);
    }

    public function test_invalid_lookup_mode_falls_back_to_exact(): void
    {
        ApplicationSetting::setValue('salary.lookup_mode', 'ngawur');

        $this->assertSame('exact', $this->svc->lookupMode());
    }

    public function test_missing_grade_or_service_years_needs_verification(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');

        $this->assertTrue($this->svc->lookup(null, 4, $this->on('2026-03-01'))->needsVerification);
        $this->assertTrue($this->svc->lookup('III/a', null, $this->on('2026-03-01'))->needsVerification);
    }

    private function record(array $override = []): KgbRecord
    {
        $e = Employee::factory()->create(['employment_type' => 'PNS', 'pns_tmt' => '2018-03-01']);

        return KgbRecord::create(array_merge([
            'employee_id' => $e->id, 'basis_type' => 'kgb_sebelumnya', 'cycle_years' => 2,
            'planned_tmt' => '2026-03-01', 'status' => KgbStatus::Upcoming->value, 'grade_used' => 'III/a',
        ], $override));
    }

    public function test_snapshot_is_saved_on_the_kgb_record(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');
        $kgb = $this->record();

        $r = $this->svc->applyToRecord($kgb, 4);

        $kgb->refresh();
        $this->assertFalse($r->needsVerification);
        $this->assertSame($v->id, $kgb->salary_table_id);
        $this->assertSame('1100000.00', $kgb->new_salary);
        $this->assertSame(4, $kgb->service_years_used);
        $this->assertNull($kgb->old_salary); // gaji lama belum ditentukan (menunggu aturan)
    }

    public function test_later_table_changes_do_not_alter_a_saved_snapshot(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $row = $this->row($v, 'III/a', 4, '1100000');
        $kgb = $this->record();
        $this->svc->applyToRecord($kgb, 4);

        $row->update(['amount' => '9999999']);
        $this->table('v2', '2027-01-01');

        $this->assertSame('1100000.00', $kgb->fresh()->new_salary);
    }

    public function test_finished_kgb_snapshot_is_never_overwritten(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');
        $kgb = $this->record([
            'status' => KgbStatus::Selesai->value, 'effective_tmt' => '2026-03-01',
            'new_salary' => '1000000', 'service_years_used' => 3,
        ]);

        $this->svc->applyToRecord($kgb, 4);

        $kgb->refresh();
        $this->assertSame('1000000.00', $kgb->new_salary);
        $this->assertSame(3, $kgb->service_years_used);
        $this->assertNull($kgb->salary_table_id);
    }

    public function test_snapshot_uses_effective_tmt_to_pick_the_table(): void
    {
        $v1 = $this->table('v1', '2024-01-01', '2026-04-30');
        $v2 = $this->table('v2', '2026-05-01');
        $this->row($v1, 'III/a', 4, '1100000');
        $this->row($v2, 'III/a', 4, '1300000');
        $kgb = $this->record(['planned_tmt' => '2026-03-01', 'effective_tmt' => '2026-05-01']);

        $this->svc->applyToRecord($kgb, 4);

        $this->assertSame($v2->id, $kgb->fresh()->salary_table_id);
        $this->assertSame('1300000.00', $kgb->fresh()->new_salary);
    }

    public function test_snapshot_changes_nothing_when_amount_cannot_be_determined(): void
    {
        $kgb = $this->record(['new_salary' => '1000000']);

        $r = $this->svc->applyToRecord($kgb, 4); // belum ada tabel gaji

        $this->assertTrue($r->needsVerification);
        $this->assertSame('1000000.00', $kgb->fresh()->new_salary);
        $this->assertNull($kgb->fresh()->salary_table_id);
    }

    public function test_record_without_grade_is_not_calculated(): void
    {
        $v = $this->table('v1', '2024-01-01');
        $this->row($v, 'III/a', 4, '1100000');
        $kgb = $this->record(['grade_used' => null]);

        $this->assertTrue($this->svc->applyToRecord($kgb, 4)->needsVerification);
        $this->assertNull($kgb->fresh()->new_salary);
    }
}
