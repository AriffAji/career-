<?php

namespace Tests\Feature;

use App\Enums\PromotionStatus;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\KgbRecord;
use App\Models\PromotionRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PromotionFinalizeTest extends TestCase
{
    use RefreshDatabase;

    private Employee $e;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-31 09:00:00');
        Storage::set('local', Storage::build([
            'driver' => 'local',
            'root' => sys_get_temp_dir().'/si-career-test-'.uniqid(),
        ]));
        $this->e = Employee::factory()->create([
            'employment_type' => 'PNS', 'grade' => 'III/a', 'rank_name' => 'Penata Muda', 'rank_tmt' => '2022-04-01',
        ]);
        $this->e->rankHistories()->get()->each->delete();
        $this->actingAs(User::factory()->create());
    }

    private function send(array $data = [])
    {
        $r = PromotionRecord::create(array_merge([
            'employee_id' => $this->e->id, 'planned_tmt' => '2026-04-01', 'effective_tmt' => '2026-04-01',
            'status' => PromotionStatus::Diproses, 'new_rank_name' => 'Penata Muda Tk. I', 'new_grade' => 'III/b',
            'sk_number' => 'UJI/1', 'sk_date' => '2026-03-01',
        ], $data));

        return $this->post(route('employees.promotion.record.finalize', [$this->e, $r]), [
            'file' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
        ]);
    }

    public function test_finalize_updates_history_profile_timeline_and_open_kgb(): void
    {
        $kgb = KgbRecord::create([
            'employee_id' => $this->e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
            'planned_tmt' => '2027-03-01', 'status' => 'upcoming',
        ]);

        $this->withoutExceptionHandling();
        $this->send()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(PromotionStatus::Selesai, PromotionRecord::firstOrFail()->status);

        $this->assertSame('III/b', $this->e->fresh()->grade);
        $this->assertSame(2, $this->e->rankHistories()->count());
        $this->assertSame(1, EmployeeCareerEvent::whereNotNull('promotion_record_id')->count());
        $this->assertSame('III/b', $kgb->fresh()->grade_used);
        $this->assertDatabaseHas('employee_documents', ['category' => 'sk_pangkat', 'document_number' => 'UJI/1']);
    }

    public function test_incomplete_sk_data_is_rejected(): void
    {
        $this->send(['sk_number' => null])->assertSessionHasErrors('file');

        $this->assertSame('III/a', $this->e->fresh()->grade);
        $this->assertDatabaseCount('employee_documents', 0);
    }

    public function test_future_tmt_does_not_change_profile_yet(): void
    {
        $this->send(['effective_tmt' => '2027-04-01'])->assertSessionHasNoErrors();

        $this->assertSame('III/a', $this->e->fresh()->grade);
    }
}
