<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Services\KgbScheduleImportService;
use App\Services\KgbScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class KgbScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = ['No', 'Nama', 'NIP', 'GOL', 'Jabatan', 'KGB', 'Dalam 2 tahun naik pangkat atau tidak', null];

    /** @var list<string> */
    private array $files = [];

    private KgbScheduleImportService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(KgbScheduleImportService::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function sheet(array $rows, ?array $header = self::HEADER): string
    {
        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        $all = $header === null ? $rows : array_merge([$header], $rows);

        foreach ($all as $r => $row) {
            foreach ($row as $c => $v) {
                $cell = Coordinate::stringFromColumnIndex($c + 1).($r + 1);
                if (is_string($v)) {
                    $ws->setCellValueExplicit($cell, $v, DataType::TYPE_STRING);
                } elseif ($v !== null) {
                    $ws->setCellValue($cell, $v);
                }
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kgb-uji-'.uniqid().'.xlsx';
        (new Xlsx($book))->save($path);
        $this->files[] = $path;

        return $path;
    }

    private function row(mixed $nip, mixed $date, ?string $note = null, ?string $fix = null): array
    {
        return [1, 'Nama Uji', $nip, 'III/a', 'Jabatan Uji', $date, $note, $fix];
    }

    private function employee(string $nip, array $override = []): Employee
    {
        return Employee::factory()->create(array_merge(
            ['nip' => $nip, 'employment_type' => 'PNS', 'pns_tmt' => '2018-03-01'], $override
        ));
    }

    public function test_creates_manual_upcoming_record_with_note_history_and_fix_marker(): void
    {
        $e = $this->employee('198001012005011001');

        $r = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027', 'Ya', 'Fix')]));

        $this->assertSame([], $r['errors']);
        $this->assertCount(1, $r['created']);

        $rec = KgbRecord::firstOrFail();
        $this->assertSame($e->id, $rec->employee_id);
        $this->assertSame('manual', $rec->basis_type);
        $this->assertSame(KgbStatus::Upcoming, $rec->status);
        $this->assertSame('2027-01-01', $rec->planned_tmt->toDateString());
        $this->assertSame(2, $rec->cycle_years);
        $this->assertNull($rec->effective_tmt);
        $this->assertNull($rec->new_salary);
        $this->assertStringContainsString('Ya', $rec->notes);
        $this->assertNotNull($rec->verified_at);
        $this->assertCount(1, $rec->statusHistories);
    }

    public function test_without_fix_the_record_is_not_verified(): void
    {
        $this->employee('198001012005011001');

        $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027')]));

        $this->assertNull(KgbRecord::firstOrFail()->verified_at);
        $this->assertNull(KgbRecord::firstOrFail()->notes);
    }

    public function test_fix_in_a_titled_status_column_is_recognised(): void
    {
        $this->employee('198001012005011001');
        $header = ['No', 'Nama', 'NIP', 'GOL', 'Jabatan', 'KGB', 'Catatan', 'Status'];

        $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-03-2027', null, 'FIX')], $header));

        $this->assertNotNull(KgbRecord::firstOrFail()->verified_at);
    }

    public function test_apostrophe_prefixes_and_plain_text_nip_are_matched(): void
    {
        $this->employee('198001012005011001');
        $this->employee('198001012005011002');
        $this->employee('198001012005011003');

        $r = $this->svc->run($this->sheet([
            $this->row("\u{2018}198001012005011001", '01-01-2027'),
            $this->row("\u{2019}198001012005011002", '01-03-2027'),
            $this->row('198001012005011003', '01-06-2027'),
        ]));

        $this->assertSame([], $r['errors']);
        $this->assertSame(3, KgbRecord::count());
    }

    public function test_unknown_nip_is_an_error_and_other_rows_still_import(): void
    {
        $this->employee('198001012005011001');

        $r = $this->svc->run($this->sheet([
            $this->row("\u{2018}199999999999999999", '01-01-2027'),
            $this->row("\u{2018}198001012005011001", '01-01-2027'),
        ]));

        $this->assertCount(1, $r['errors']);
        $this->assertStringContainsString('tidak ditemukan', $r['errors'][0]);
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_nip_stored_as_number_is_rejected(): void
    {
        $this->employee('198001012005011001');

        // Excel menyimpan angka 18 digit sebagai desimal berpresisi 15 digit; digit terakhir hilang.
        $r = $this->svc->run($this->sheet([$this->row(1.98001012005011E+17, '01-01-2027')]));

        $this->assertStringContainsString('tersimpan sebagai angka', implode(' ', $r['errors']));
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_date_formats_and_invalid_dates(): void
    {
        $this->employee('198001012005011001');
        $this->employee('198001012005011002');
        $this->employee('198001012005011003');
        $this->employee('198001012005011004');

        $r = $this->svc->run($this->sheet([
            $this->row("\u{2018}198001012005011001", '1/2/2027'),
            $this->row("\u{2018}198001012005011002", '2027-03-01'),
            $this->row("\u{2018}198001012005011003", ExcelDate::PHPToExcel(new \DateTime('2027-06-01'))),
            $this->row("\u{2018}198001012005011004", 'bukan tanggal'),
        ]));

        $dates = KgbRecord::orderBy('id')->get()->map(fn ($x) => $x->planned_tmt->toDateString())->all();
        $this->assertSame(['2027-02-01', '2027-03-01', '2027-06-01'], $dates);
        $this->assertStringContainsString('tidak terbaca', implode(' ', $r['errors']));
    }

    public function test_running_twice_is_idempotent_and_fix_can_be_added_later(): void
    {
        $this->employee('198001012005011001');

        $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027')]));
        $this->assertNull(KgbRecord::firstOrFail()->verified_at);

        $again = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027', null, 'Fix')]));
        $this->assertCount(0, $again['created']);
        $this->assertCount(1, $again['existing']);
        $this->assertCount(1, $again['verified']);
        $this->assertNotNull(KgbRecord::firstOrFail()->verified_at);

        $third = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027', null, 'Fix')]));
        $this->assertCount(0, $third['verified']);
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_existing_open_record_with_other_date_is_a_conflict_not_a_duplicate(): void
    {
        $e = $this->employee('198001012005011001');
        KgbRecord::create(['employee_id' => $e->id, 'basis_type' => 'tmt_pns', 'cycle_years' => 2,
            'planned_tmt' => '2026-03-01', 'status' => KgbStatus::Upcoming->value]);

        $r = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027')]));

        $this->assertCount(1, $r['conflicts']);
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_date_must_be_after_the_last_realized_kgb(): void
    {
        $e = $this->employee('198001012005011001');
        KgbRecord::create(['employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
            'planned_tmt' => '2025-03-01', 'effective_tmt' => '2025-03-01', 'status' => KgbStatus::Selesai->value]);

        $before = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2025')]));
        $this->assertCount(1, $before['conflicts']);

        $after = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-03-2027')]));
        $this->assertCount(1, $after['created']);
        $this->assertSame(2, KgbRecord::count());
    }

    public function test_pppk_and_date_not_after_tmt_pns_are_errors(): void
    {
        $this->employee('198001012005011001', ['employment_type' => 'PPPK', 'pns_tmt' => null]);
        $this->employee('198001012005011002', ['pns_tmt' => '2027-01-01']);

        $r = $this->svc->run($this->sheet([
            $this->row("\u{2018}198001012005011001", '01-01-2027'),
            $this->row("\u{2018}198001012005011002", '01-01-2027'),
        ]));

        $this->assertCount(2, $r['errors']);
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_duplicate_nip_in_file_skips_both_rows(): void
    {
        $this->employee('198001012005011001');

        $r = $this->svc->run($this->sheet([
            $this->row("\u{2018}198001012005011001", '01-01-2027'),
            $this->row("\u{2018}198001012005011001", '01-03-2027'),
        ]));

        $this->assertCount(2, $r['errors']);
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->employee('198001012005011001');

        $r = $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027', null, 'Fix')]), true);

        $this->assertTrue($r['dry_run']);
        $this->assertCount(1, $r['created']);
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_missing_headers_are_reported_and_nothing_is_saved(): void
    {
        $this->employee('198001012005011001');

        $r = $this->svc->run($this->sheet([[1, 'Nama', "\u{2018}198001012005011001", '01-01-2027']], null));

        $this->assertStringContainsString('tidak ditemukan', $r['errors'][0]);
        $this->assertSame(0, KgbRecord::count());
    }

    public function test_schedule_service_treats_imported_record_as_running_schedule(): void
    {
        $e = $this->employee('198001012005011001');
        $this->svc->run($this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027')]));

        $schedule = app(KgbScheduleService::class);
        $result = $schedule->calculate($e->fresh(), CarbonImmutable::parse('2026-12-28'));

        $this->assertFalse($result->needsVerification);
        $this->assertSame('2027-01-01', $result->date->toDateString());
        $this->assertSame('jadwal_berjalan', $result->basis);
        $this->assertNull($schedule->ensureNextRecord($e->fresh(), CarbonImmutable::parse('2026-12-28')));
        $this->assertSame(1, KgbRecord::count());
    }

    public function test_command_reports_problems_but_saves_valid_rows(): void
    {
        $this->employee('198001012005011001');
        $path = $this->sheet([
            $this->row("\u{2018}198001012005011001", '01-01-2027'),
            $this->row("\u{2018}199999999999999999", '01-01-2027'),
        ]);

        $this->artisan('kgb:import-schedule', ['file' => $path])->assertExitCode(1);
        $this->assertSame(1, KgbRecord::count());

        $this->artisan('kgb:import-schedule', ['file' => '/tidak/ada.xlsx'])->assertExitCode(1);
    }

    public function test_command_succeeds_and_dry_run_does_not_save(): void
    {
        $this->employee('198001012005011001');
        $path = $this->sheet([$this->row("\u{2018}198001012005011001", '01-01-2027')]);

        $this->artisan('kgb:import-schedule', ['file' => $path, '--dry-run' => true])->assertExitCode(0);
        $this->assertSame(0, KgbRecord::count());

        $this->artisan('kgb:import-schedule', ['file' => $path])->assertExitCode(0);
        $this->assertSame(1, KgbRecord::count());
    }
}
