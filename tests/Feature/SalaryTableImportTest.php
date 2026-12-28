<?php

namespace Tests\Feature;

use App\Models\SalaryTable;
use App\Models\SalaryTableRow;
use App\Services\SalaryService;
use App\Services\SalaryTableImportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SalaryTableImportTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    /** Membuat workbook uji bertata letak sama dengan file asli. @param array<string, array<int, array<int, mixed>>> $sheets */
    private function workbook(array $sheets): string
    {
        $book = new Spreadsheet;
        $first = true;
        foreach ($sheets as $title => $rows) {
            $ws = $first ? $book->getActiveSheet() : $book->createSheet();
            $first = false;
            $ws->setTitle($title);
            $ws->fromArray($rows, null, 'A1', true);
        }
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'gaji-uji-'.uniqid().'.xlsx';
        (new Xlsx($book))->save($path);
        $this->files[] = $path;

        return $path;
    }

    private function goldiii(array $dataRows = null): array
    {
        return array_merge([
            ['TABEL GAJI UJI (PP NOMOR 99 TAHUN 2099) - GOLONGAN III'],
            [],
            ['MKG', 'GOLONGAN III'],
            [null, 'a', 'b'],
        ], $dataRows ?? [
            [0, 1000, 1100],
            [2, 1200, 1300],
            [4, 1400, null],
        ]);
    }

    private function meta(array $override = []): array
    {
        return array_merge(['name' => 'Tabel Uji', 'version' => 'v1', 'effective_from' => '2024-01-01'], $override);
    }

    public function test_parses_wide_format_into_normalised_rows(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook(['Golongan III' => $this->goldiii()]));

        $this->assertSame([], $r['errors']);
        $this->assertSame(5, count($r['rows'])); // sel kosong (4/b) tidak dibuat
        $this->assertSame(['III' => 5], $r['counts']);
        $this->assertContains(['grade' => 'III/a', 'service_years' => 2, 'amount' => '1200.00'], $r['rows']);
        $this->assertContains(['grade' => 'III/b', 'service_years' => 0, 'amount' => '1100.00'], $r['rows']);
        $this->assertNotContains(['grade' => 'III/b', 'service_years' => 4, 'amount' => '0.00'], $r['rows']);
        $this->assertSame('PP NOMOR 99 TAHUN 2099', $r['regulation']);
    }

    public function test_other_sheets_are_ignored(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook([
            'Semua Golongan' => [['isi', 'apa saja'], [1, 2]],
            'Golongan III' => $this->goldiii(),
        ]));

        $this->assertSame([], $r['errors']);
        $this->assertSame(5, count($r['rows']));
    }

    public function test_non_numeric_amount_is_an_error_with_cell_reference(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook([
            'Golongan III' => $this->goldiii([[0, 1000, 'abc']]),
        ]));

        $this->assertNotEmpty($r['errors']);
        $this->assertStringContainsString('C5', $r['errors'][0]);
    }

    public function test_zero_or_negative_amount_is_an_error(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook([
            'Golongan III' => $this->goldiii([[0, 0, -5]]),
        ]));

        $this->assertCount(2, $r['errors']);
    }

    public function test_duplicate_mkg_row_is_an_error(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook([
            'Golongan III' => $this->goldiii([[0, 1000, null], [0, 1001, null]]),
        ]));

        $this->assertStringContainsString('lebih dari sekali', implode(' ', $r['errors']));
    }

    public function test_amount_without_mkg_is_an_error(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook([
            'Golongan III' => $this->goldiii([[null, 1000, null]]),
        ]));

        $this->assertStringContainsString('kolom MKG kosong', implode(' ', $r['errors']));
    }

    public function test_workbook_without_golongan_sheets_is_rejected(): void
    {
        $r = app(SalaryTableImportService::class)->parse($this->workbook(['Lain' => [[1, 2]]]));

        $this->assertStringContainsString('Tidak ada sheet', $r['errors'][0]);
    }

    public function test_corrupt_file_is_reported_not_thrown(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rusak-'.uniqid().'.xlsx';
        file_put_contents($path, 'bukan excel');
        $this->files[] = $path;

        $r = app(SalaryTableImportService::class)->parse($path);

        $this->assertNotEmpty($r['errors']);
    }

    public function test_import_saves_table_and_rows(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);

        $table = app(SalaryTableImportService::class)->import($path, $this->meta());

        $this->assertSame(5, SalaryTableRow::where('salary_table_id', $table->id)->count());
        $this->assertSame('PP NOMOR 99 TAHUN 2099', $table->regulation_reference);
        $this->assertSame(basename($path), $table->source_file);
        $this->assertSame('2024-01-01', $table->effective_from->toDateString());
        $this->assertNull($table->effective_to);
    }

    public function test_invalid_file_saves_nothing(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii([[0, 1000, 'abc']])]);

        try {
            app(SalaryTableImportService::class)->import($path, $this->meta());
            $this->fail('Seharusnya ditolak.');
        } catch (\RuntimeException) {
        }

        $this->assertSame(0, SalaryTable::count());
        $this->assertSame(0, SalaryTableRow::count());
    }

    public function test_same_name_and_version_is_refused_and_old_rows_stay(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);
        $svc = app(SalaryTableImportService::class);
        $svc->import($path, $this->meta());

        $this->expectException(\RuntimeException::class);
        try {
            $svc->import($path, $this->meta(['effective_from' => '2025-01-01']));
        } finally {
            $this->assertSame(1, SalaryTable::count());
            $this->assertSame(5, SalaryTableRow::count());
        }
    }

    public function test_overlapping_table_is_refused_by_default(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);
        $svc = app(SalaryTableImportService::class);
        $svc->import($path, $this->meta());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tumpang tindih');
        $svc->import($path, $this->meta(['version' => 'v2', 'effective_from' => '2026-01-01']));
    }

    public function test_close_previous_ends_old_table_the_day_before(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);
        $svc = app(SalaryTableImportService::class);
        $old = $svc->import($path, $this->meta());

        $new = $svc->import($path, $this->meta(['version' => 'v2', 'effective_from' => '2026-01-01']), true);

        $this->assertSame('2025-12-31', $old->fresh()->effective_to->toDateString());
        $this->assertNull($new->effective_to);
        $this->assertSame(5, SalaryTableRow::where('salary_table_id', $old->id)->count()); // baris lama utuh
    }

    public function test_invalid_dates_are_refused(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);
        $svc = app(SalaryTableImportService::class);

        $this->expectException(\InvalidArgumentException::class);
        $svc->import($path, $this->meta(['effective_from' => '2024-05-01', 'effective_to' => '2024-01-01']));
    }

    public function test_imported_table_is_found_by_salary_lookup_with_the_right_version(): void
    {
        $svc = app(SalaryTableImportService::class);
        $svc->import($this->workbook(['Golongan III' => $this->goldiii()]), $this->meta(['effective_to' => '2025-12-31']));
        $svc->import($this->workbook(['Golongan III' => $this->goldiii([[2, 5000, 5100]])]), $this->meta(['version' => 'v2', 'effective_from' => '2026-01-01']));

        $lookup = app(SalaryService::class);
        $this->assertSame('1200.00', $lookup->lookup('III/a', 2, CarbonImmutable::parse('2025-06-01'))->amount);
        $this->assertSame('5000.00', $lookup->lookup('III/a', 2, CarbonImmutable::parse('2026-06-01'))->amount);
        $this->assertTrue($lookup->lookup('III/b', 4, CarbonImmutable::parse('2025-06-01'))->needsVerification); // sel kosong tidak ditebak
    }

    public function test_command_dry_run_validates_without_saving(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);

        $this->artisan('salary:import', ['file' => $path, '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, SalaryTable::count());
    }

    public function test_command_requires_from_date_and_version(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);

        $this->artisan('salary:import', ['file' => $path, '--table-version' => 'v1'])->assertExitCode(1);
        $this->artisan('salary:import', ['file' => $path, '--from' => '2024-01-01'])->assertExitCode(1);

        $this->assertSame(0, SalaryTable::count());
    }

    public function test_command_imports_and_missing_file_fails(): void
    {
        $path = $this->workbook(['Golongan III' => $this->goldiii()]);

        $this->artisan('salary:import', ['file' => $path, '--from' => '2024-01-01', '--table-version' => 'v1'])->assertExitCode(0);
        $this->assertSame(1, SalaryTable::count());

        $this->artisan('salary:import', ['file' => '/tidak/ada.xlsx', '--from' => '2024-01-01', '--table-version' => 'v9'])->assertExitCode(1);
    }
}
