<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\Employee;
use App\Models\KgbNotification;
use App\Models\KgbPostponement;
use App\Models\KgbRecord;
use App\Models\KgbStatusHistory;
use App\Models\SalaryTable;
use App\Models\SalaryTableRow;
use App\Services\CareerTimelineService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KgbStructureTest extends TestCase
{
    use RefreshDatabase;

    private function record(Employee $e, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id,
            'basis_type' => 'tmt_pns',
            'cycle_years' => 2,
            'planned_tmt' => '2020-03-01',
            'status' => KgbStatus::Upcoming->value,
        ], $override));
    }

    public function test_record_defaults_status_enum_and_no_invented_salary(): void
    {
        $e = Employee::factory()->create();
        $r = $this->record($e)->fresh();

        $this->assertSame(KgbStatus::Upcoming, $r->status);
        $this->assertSame('2020-03-01', $r->planned_tmt->toDateString());
        $this->assertNull($r->effective_tmt);
        $this->assertNull($r->old_salary);
        $this->assertNull($r->new_salary);
        $this->assertCount(1, $e->kgbRecords);
    }

    public function test_records_can_be_chained_by_previous_record(): void
    {
        $e = Employee::factory()->create();
        $first = $this->record($e);
        $second = $this->record($e, [
            'previous_record_id' => $first->id, 'basis_type' => 'kgb_sebelumnya', 'planned_tmt' => '2022-03-01',
        ]);

        $this->assertSame($first->id, $second->previousRecord->id);
    }

    public function test_one_record_can_have_several_postponements_and_original_stays(): void
    {
        $e = Employee::factory()->create();
        $original = $this->record($e, ['planned_tmt' => '2026-03-01', 'status' => KgbStatus::Ditunda->value]);
        $resulting = $this->record($e, [
            'planned_tmt' => '2027-03-01', 'basis_type' => 'penundaan', 'previous_record_id' => $original->id,
        ]);

        KgbPostponement::create([
            'employee_id' => $e->id, 'kgb_record_id' => $original->id,
            'original_tmt' => '2026-03-01', 'postponed_tmt' => '2027-03-01',
            'decision_number' => 'KEP-1', 'decision_date' => '2026-02-10',
            'resulting_record_id' => $resulting->id,
        ]);
        KgbPostponement::create([
            'employee_id' => $e->id, 'kgb_record_id' => $original->id,
            'original_tmt' => '2026-03-01', 'postponed_tmt' => '2028-03-01',
            'decision_number' => 'KEP-2', 'decision_date' => '2027-02-10',
        ]);

        $this->assertCount(2, $original->fresh()->postponements);
        $this->assertSame('2026-03-01', $original->fresh()->planned_tmt->toDateString());
        $this->assertSame($resulting->id, $original->postponements()->orderBy('id')->first()->resultingRecord->id);
        $this->assertSame('2026-02-10', $original->postponements()->orderBy('id')->first()->decision_date->toDateString());
    }

    public function test_salary_row_is_unique_per_table_grade_and_years(): void
    {
        $table = SalaryTable::create(['name' => 'Gaji PNS', 'version' => 'v1', 'effective_from' => '2024-01-01']);
        SalaryTableRow::create(['salary_table_id' => $table->id, 'grade' => 'III/a', 'service_years' => 4, 'amount' => 1000000]);

        $this->expectException(QueryException::class);
        SalaryTableRow::create(['salary_table_id' => $table->id, 'grade' => 'III/a', 'service_years' => 4, 'amount' => 2000000]);
    }

    public function test_same_grade_can_exist_in_another_salary_table_version(): void
    {
        $v1 = SalaryTable::create(['name' => 'Gaji PNS', 'version' => 'v1', 'effective_from' => '2020-01-01', 'effective_to' => '2023-12-31']);
        $v2 = SalaryTable::create(['name' => 'Gaji PNS', 'version' => 'v2', 'effective_from' => '2024-01-01']);

        SalaryTableRow::create(['salary_table_id' => $v1->id, 'grade' => 'III/a', 'service_years' => 4, 'amount' => 1000000]);
        SalaryTableRow::create(['salary_table_id' => $v2->id, 'grade' => 'III/a', 'service_years' => 4, 'amount' => 1100000]);

        $this->assertSame(2, SalaryTableRow::where('grade', 'III/a')->count());
    }

    public function test_notification_is_unique_per_record_type_and_schedule(): void
    {
        $e = Employee::factory()->create();
        $r = $this->record($e);
        $data = [
            'employee_id' => $e->id, 'kgb_record_id' => $r->id, 'type' => 'h3_bulan',
            'schedule_tmt' => '2020-03-01', 'notify_on' => '2019-12-01',
        ];
        KgbNotification::create($data);

        // Jadwal berubah: pengingat baru boleh dibuat, yang lama tetap ada sebagai riwayat.
        KgbNotification::create(['schedule_tmt' => '2021-03-01', 'notify_on' => '2020-12-01'] + $data);
        $this->assertSame(2, KgbNotification::where('kgb_record_id', $r->id)->count());

        $this->expectException(QueryException::class);
        KgbNotification::create($data);
    }

    public function test_status_history_is_kept_in_order(): void
    {
        $e = Employee::factory()->create();
        $r = $this->record($e);

        KgbStatusHistory::create(['kgb_record_id' => $r->id, 'from_status' => null, 'to_status' => 'upcoming', 'changed_at' => '2026-01-01 08:00:00']);
        KgbStatusHistory::create(['kgb_record_id' => $r->id, 'from_status' => 'upcoming', 'to_status' => 'perlu_persiapan', 'changed_at' => '2026-02-01 08:00:00']);

        $this->assertSame(['upcoming', 'perlu_persiapan'], $r->statusHistories->pluck('to_status')->all());
    }

    public function test_employee_with_kgb_cannot_be_deleted(): void
    {
        $e = Employee::factory()->create();
        $this->record($e);

        $this->expectException(QueryException::class);
        DB::table('employees')->where('id', $e->id)->delete();
    }

    public function test_career_timeline_can_reference_kgb_record_and_postponement(): void
    {
        $e = Employee::factory()->create();
        $r = $this->record($e, ['status' => KgbStatus::Ditunda->value]);
        $p = KgbPostponement::create([
            'employee_id' => $e->id, 'kgb_record_id' => $r->id,
            'original_tmt' => '2020-03-01', 'postponed_tmt' => '2021-03-01',
        ]);

        $svc = app(CareerTimelineService::class);
        $svc->recordSource('kgb_record_id', $r->id, $e->id, ['category' => 'kgb', 'event_date' => '2020-03-01', 'title' => 'KGB']);
        $svc->recordSource('kgb_postponement_id', $p->id, $e->id, ['category' => 'kgb_penundaan', 'event_date' => '2021-03-01', 'title' => 'Penundaan KGB']);

        $this->assertSame('KGB', $r->careerEvent->title);
        $this->assertSame('Penundaan KGB', $p->careerEvent->title);
    }

    public function test_career_event_rejects_nonexistent_kgb_record(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('FK tambahan lewat ALTER tidak dipaksa di SQLite.');
        }

        $e = Employee::factory()->create();

        $this->expectException(QueryException::class);
        app(CareerTimelineService::class)->recordSource('kgb_record_id', 999999, $e->id, [
            'category' => 'kgb', 'event_date' => '2020-03-01', 'title' => 'KGB palsu',
        ]);
    }
}
