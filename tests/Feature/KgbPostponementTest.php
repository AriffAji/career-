<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\EmployeeDocument;
use App\Models\KgbPostponement;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\KgbScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KgbPostponementTest extends TestCase
{
    use RefreshDatabase;

    private string $storageRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // Folder sementara di luar proyek (menghindari izin storage\framework\testing di Windows).
        $this->storageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'si-career-kgb-'.uniqid();
        mkdir($this->storageRoot, 0777, true);
        config(['filesystems.disks.local.root' => $this->storageRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('local');
        File::deleteDirectory($this->storageRoot);

        parent::tearDown();
    }

    private function employee(array $override = []): Employee
    {
        return Employee::factory()->create(array_merge(['employment_type' => 'PNS', 'pns_tmt' => '2018-03-01'], $override));
    }

    private function record(Employee $e, string $planned, KgbStatus $status = KgbStatus::Upcoming, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id, 'basis_type' => 'kgb_sebelumnya', 'cycle_years' => 2,
            'planned_tmt' => $planned, 'status' => $status->value,
        ], $override));
    }

    private function postpone(Employee $e, KgbRecord $r, array $data = [])
    {
        return $this->actingAs(User::factory()->create())->post(
            route('employees.kgb.postpone', [$e, $r]),
            array_merge([
                'postponed_tmt' => '2027-03-01',
                'decision_date' => '2026-02-10',
                'decision_number' => 'KEP-1/2026',
                'reason' => 'Belum memenuhi syarat',
            ], $data)
        );
    }

    public function test_guest_is_redirected(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->get(route('employees.kgb.show', $e))->assertRedirect(route('login'));
        $this->post(route('employees.kgb.postpone', [$e, $r]), [])->assertRedirect(route('login'));
        $this->post(route('employees.kgb.ensure', $e))->assertRedirect(route('login'));
    }

    public function test_kgb_page_opens_with_next_schedule_and_postpone_form(): void
    {
        $e = $this->employee(['pns_tmt' => '2025-03-01']);
        $this->record($e, '2027-03-01');

        $this->actingAs(User::factory()->create())
            ->get(route('employees.kgb.show', $e))
            ->assertOk()
            ->assertSee('01-03-2027')
            ->assertSee('Catat penundaan');
    }

    public function test_page_for_pppk_shows_manual_verification(): void
    {
        $e = $this->employee(['employment_type' => 'PPPK', 'pns_tmt' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('employees.kgb.show', $e))
            ->assertOk()
            ->assertSee('Perlu verifikasi manual');
    }

    public function test_postponement_keeps_original_and_creates_new_schedule(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('employees.kgb.show', $e));

        $r->refresh();
        $this->assertSame(KgbStatus::Ditunda, $r->status);
        $this->assertSame('2026-03-01', $r->planned_tmt->toDateString());

        $p = KgbPostponement::firstOrFail();
        $this->assertSame('2026-03-01', $p->original_tmt->toDateString());
        $this->assertSame('2027-03-01', $p->postponed_tmt->toDateString());
        $this->assertSame('2026-02-10', $p->decision_date->toDateString());
        $this->assertSame(12, $p->duration_months);
        $this->assertSame('KEP-1/2026', $p->decision_number);

        $new = KgbRecord::findOrFail($p->resulting_record_id);
        $this->assertSame('penundaan', $new->basis_type);
        $this->assertSame('2027-03-01', $new->planned_tmt->toDateString());
        $this->assertSame(KgbStatus::Upcoming, $new->status);
        $this->assertSame($r->id, $new->previous_record_id);
        $this->assertSame(2, KgbRecord::count());
    }

    public function test_postponement_is_not_counted_as_realized_kgb(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r);

        $new = KgbRecord::where('basis_type', 'penundaan')->firstOrFail();
        $this->assertNull($new->effective_tmt);
        $this->assertNull($new->new_salary);
        $this->assertNull($r->fresh()->effective_tmt);
        $this->assertSame(0, KgbRecord::where('status', KgbStatus::Selesai->value)->count());
    }

    public function test_status_histories_are_written_for_both_records(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r);

        $this->assertSame('ditunda', $r->statusHistories()->get()->last()->to_status);
        $this->assertSame('upcoming', $r->statusHistories()->get()->last()->from_status);
        $new = KgbRecord::where('basis_type', 'penundaan')->firstOrFail();
        $this->assertSame(['upcoming'], $new->statusHistories->pluck('to_status')->all());
    }

    public function test_timeline_event_has_decision_date_and_new_tmt_separately(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r);

        $p = KgbPostponement::firstOrFail();
        $event = EmployeeCareerEvent::where('kgb_postponement_id', $p->id)->firstOrFail();

        $this->assertSame('kgb_penundaan', $event->category);
        $this->assertSame('2026-02-10', $event->event_date->toDateString());
        $this->assertSame('10-02-2026', $event->detail['Tanggal keputusan']);
        $this->assertSame('01-03-2027', $event->detail['TMT hasil penundaan']);
        $this->assertSame('01-03-2026', $event->detail['Jadwal KGB awal']);
    }

    public function test_schedule_follows_new_tmt_after_postponement(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');
        $this->postpone($e, $r);

        $result = app(KgbScheduleService::class)->calculate($e, CarbonImmutable::parse('2026-12-22'));

        $this->assertSame('2027-03-01', $result->date->toDateString());
        $this->assertSame('jadwal_berjalan', $result->basis);
    }

    public function test_repeated_postponement_in_next_cycle_never_returns_to_tmt_pns(): void
    {
        $e = $this->employee();
        $r2026 = $this->record($e, '2026-03-01');
        $this->postpone($e, $r2026);

        // KGB 2027 terealisasi, jadwal berikutnya 2029 dibuat sistem, lalu ditunda ke 2030.
        KgbRecord::where('basis_type', 'penundaan')->update(['status' => KgbStatus::Selesai->value, 'effective_tmt' => '2027-03-01']);
        $r2029 = app(KgbScheduleService::class)->ensureNextRecord($e, CarbonImmutable::parse('2027-06-01'));
        $this->assertSame('2029-03-01', $r2029->planned_tmt->toDateString());

        $this->postpone($e, $r2029, ['postponed_tmt' => '2030-03-01', 'decision_date' => '2029-02-05', 'decision_number' => 'KEP-2/2029'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, KgbPostponement::count());
        $this->assertSame('2026-03-01', $r2026->fresh()->planned_tmt->toDateString());
        $this->assertSame('2029-03-01', $r2029->fresh()->planned_tmt->toDateString());
        $this->assertSame(KgbStatus::Ditunda, $r2029->fresh()->status);

        $result = app(KgbScheduleService::class)->calculate($e, CarbonImmutable::parse('2029-06-01'));
        $this->assertSame('2030-03-01', $result->date->toDateString());
    }

    public function test_second_decision_on_same_schedule_adds_record_and_keeps_the_old_one(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');
        $this->postpone($e, $r);

        $this->postpone($e, $r, ['postponed_tmt' => '2028-03-01', 'decision_date' => '2027-01-20', 'decision_number' => 'KEP-2/2027'])
            ->assertSessionHasNoErrors();

        $postponements = $r->postponements()->orderBy('id')->get();
        $this->assertCount(2, $postponements);
        $this->assertSame('2027-03-01', $postponements[0]->postponed_tmt->toDateString());
        $this->assertSame('KEP-1/2026', $postponements[0]->decision_number);
        $this->assertSame('2028-03-01', $postponements[1]->postponed_tmt->toDateString());
        $this->assertSame(24, $postponements[1]->duration_months);

        $this->assertSame(2, KgbRecord::count());
        $this->assertSame('2028-03-01', KgbRecord::where('basis_type', 'penundaan')->first()->planned_tmt->toDateString());
        $this->assertSame(2, EmployeeCareerEvent::where('category', 'kgb_penundaan')->count());
    }

    public function test_postponed_schedule_that_is_already_processed_cannot_be_postponed_again(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');
        $this->postpone($e, $r);
        KgbRecord::where('basis_type', 'penundaan')->update(['sk_number' => '123/SK/2027']);

        $this->postpone($e, $r, ['postponed_tmt' => '2028-03-01'])->assertSessionHasErrors('record');

        $this->assertSame(1, KgbPostponement::count());
    }

    public function test_finished_and_cancelled_kgb_cannot_be_postponed(): void
    {
        $e = $this->employee();
        $done = $this->record($e, '2024-03-01', KgbStatus::Selesai, ['effective_tmt' => '2024-03-01']);
        $cancelled = $this->record($e, '2026-03-01', KgbStatus::Dibatalkan);

        $this->postpone($e, $done, ['postponed_tmt' => '2025-03-01'])->assertSessionHasErrors('record');
        $this->postpone($e, $cancelled)->assertSessionHasErrors('record');

        $this->assertSame(0, KgbPostponement::count());
    }

    public function test_postponed_tmt_must_be_after_original_schedule(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r, ['postponed_tmt' => '2026-03-01'])->assertSessionHasErrors('postponed_tmt');
        $this->postpone($e, $r, ['postponed_tmt' => '2025-01-01'])->assertSessionHasErrors('postponed_tmt');

        $this->assertSame(KgbStatus::Upcoming, $r->fresh()->status);
        $this->assertSame(0, KgbPostponement::count());
    }

    public function test_decision_date_and_postponed_tmt_are_required(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r, ['decision_date' => ''])->assertSessionHasErrors('decision_date');
        $this->postpone($e, $r, ['postponed_tmt' => ''])->assertSessionHasErrors('postponed_tmt');
    }

    public function test_supporting_document_is_stored_privately_and_linked(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r, ['file' => UploadedFile::fake()->create('keputusan.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $doc = EmployeeDocument::firstOrFail();
        $p = KgbPostponement::firstOrFail();

        $this->assertSame('penundaan', $doc->category);
        $this->assertSame('KEP-1/2026', $doc->document_number);
        $this->assertSame($doc->id, $p->document_id);
        $this->assertTrue(Storage::disk('local')->exists($doc->stored_path));
    }

    public function test_invalid_file_is_rejected_and_nothing_is_saved(): void
    {
        $e = $this->employee();
        $r = $this->record($e, '2026-03-01');

        $this->postpone($e, $r, ['file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, KgbPostponement::count());
        $this->assertSame(0, EmployeeDocument::count());
        $this->assertSame(KgbStatus::Upcoming, $r->fresh()->status);
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_record_of_another_employee_returns_404(): void
    {
        $a = $this->employee();
        $b = $this->employee();
        $r = $this->record($a, '2026-03-01');

        $this->postpone($b, $r)->assertNotFound();

        $this->assertSame(0, KgbPostponement::count());
    }

    public function test_ensure_creates_schedule_once(): void
    {
        $e = $this->employee(['pns_tmt' => now()->subYear()->toDateString()]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('employees.kgb.ensure', $e))->assertRedirect(route('employees.kgb.show', $e));
        $this->actingAs($user)->post(route('employees.kgb.ensure', $e));

        $this->assertSame(1, KgbRecord::where('employee_id', $e->id)->count());
    }
}
