<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\EmployeeImportService;
use App\Support\ExcelValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\UsesTempStorage;
use Tests\TestCase;
use Illuminate\Support\Facades\Auth;

class EmployeeImportUploadTest extends TestCase
{
    use RefreshDatabase, UsesTempStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function xlsx(array $rows, string $name = 'pegawai.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function sampleRows(int $count = 3): array
    {
        $rows = [['NIP', 'Nama Pegawai', 'TMT PNS', 'Golongan']];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [sprintf('1990%014d', $i), "Pegawai Dummy $i", '01-03-2018', 'III/a'];
        }

        return $rows;
    }

    private function upload(array $rows, array $extra = [])
    {
        return $this->post('/impor-pegawai', ['file' => $this->xlsx($rows)] + $extra);
    }

    public function test_guest_is_redirected(): void
    {
        Auth::logout();

        $this->get('/impor-pegawai')->assertRedirect('/login');
        $this->post('/impor-pegawai')->assertRedirect('/login');
    }

    public function test_upload_page_opens(): void
    {
        $this->get('/impor-pegawai')->assertOk()->assertSee('Impor Data Pegawai');
    }

    public function test_valid_file_creates_batch_and_redirects_to_mapping(): void
    {
        $response = $this->upload($this->sampleRows(5));

        $batch = ImportBatch::firstOrFail();
        $response->assertRedirect(route('imports.mapping', $batch));
        $this->assertSame('pegawai.xlsx', $batch->file_name);
        $this->assertSame('preview', $batch->status);
        $this->assertSame(5, $batch->total_rows);
        $this->assertSame(64, strlen($batch->file_hash));
        $this->assertTrue(Storage::disk('local')->exists($batch->stored_path));
    }

    public function test_stored_file_does_not_use_original_name(): void
    {
        $this->upload($this->sampleRows());

        $batch = ImportBatch::firstOrFail();
        $this->assertStringNotContainsString('pegawai', $batch->stored_path);
    }

    public function test_upload_does_not_touch_employees(): void
    {
        Employee::factory(2)->create();

        $this->upload($this->sampleRows(5));

        $this->assertDatabaseCount('employees', 2);
    }

    public function test_non_excel_file_is_rejected(): void
    {
        $this->post('/impor-pegawai', ['file' => UploadedFile::fake()->create('dokumen.pdf', 10)])
            ->assertSessionHasErrors('file');
        $this->post('/impor-pegawai', ['file' => UploadedFile::fake()->createWithContent('virus.exe', 'abc')])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('import_batches', 0);
    }

    public function test_corrupt_excel_is_rejected_and_not_stored(): void
    {
        $file = UploadedFile::fake()->createWithContent('rusak.xlsx', 'ini bukan file excel');

        $this->post('/impor-pegawai', ['file' => $file])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('import_batches', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    public function test_empty_file_is_rejected(): void
    {
        $this->upload([[]])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('import_batches', 0);
    }

    public function test_header_row_can_be_moved(): void
    {
        $rows = array_merge([['DAFTAR PEGAWAI'], ['']], $this->sampleRows(2));

        $this->upload($rows, ['header_row' => 3])->assertSessionHasNoErrors();

        $batch = ImportBatch::firstOrFail();
        $this->assertSame(2, $batch->total_rows);
        $this->get(route('imports.mapping', $batch))->assertOk()->assertSee('Nama Pegawai');
    }

    public function test_mapping_is_suggested_from_header_names(): void
    {
        $mapping = app(EmployeeImportService::class)
            ->suggestMapping(['NIP', 'Nama Pegawai', 'TMT PNS', 'Golongan', 'Kolom Aneh']);

        $this->assertSame(0, $mapping['nip']);
        $this->assertSame(1, $mapping['full_name']);
        $this->assertSame(2, $mapping['pns_tmt']);
        $this->assertSame(3, $mapping['grade']);
        $this->assertNull($mapping['birth_date']);
    }

    public function test_valid_mapping_is_saved_and_shows_preview(): void
    {
        $this->upload($this->sampleRows(3));
        $batch = ImportBatch::firstOrFail();

        $this->post(route('imports.mapping.save', $batch), [
            'mapping' => ['nip' => 0, 'full_name' => 1, 'pns_tmt' => 2, 'grade' => 3],
        ])->assertRedirect(route('imports.preview', $batch));

        $this->assertSame(0, $batch->fresh()->column_mapping['nip']);
        $this->assertNull($batch->fresh()->column_mapping['birth_date']);

        $this->get(route('imports.preview', $batch))
            ->assertOk()
            ->assertSee('Pegawai Dummy 1')
            ->assertSee('01-03-2018');
    }

    public function test_mapping_requires_nip_and_name(): void
    {
        $this->upload($this->sampleRows());
        $batch = ImportBatch::firstOrFail();

        $this->post(route('imports.mapping.save', $batch), ['mapping' => ['nip' => 0]])
            ->assertSessionHasErrors('mapping.full_name');
        $this->post(route('imports.mapping.save', $batch), ['mapping' => ['full_name' => 1]])
            ->assertSessionHasErrors('mapping.nip');
    }

    public function test_same_excel_column_cannot_be_used_twice(): void
    {
        $this->upload($this->sampleRows());
        $batch = ImportBatch::firstOrFail();

        $this->post(route('imports.mapping.save', $batch), ['mapping' => ['nip' => 0, 'full_name' => 0]])
            ->assertSessionHasErrors('mapping');
        $this->assertNull($batch->fresh()->column_mapping);
    }

    public function test_preview_shows_only_first_10_rows(): void
    {
        $this->upload($this->sampleRows(25));
        $batch = ImportBatch::firstOrFail();
        $batch->update(['column_mapping' => ['nip' => 0, 'full_name' => 1]]);

        $this->get(route('imports.preview', $batch))
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => count($rows) === 10)
            ->assertViewHas('total', 25);
    }

    public function test_preview_without_mapping_redirects_to_mapping(): void
    {
        $this->upload($this->sampleRows());
        $batch = ImportBatch::firstOrFail();

        $this->get(route('imports.preview', $batch))->assertRedirect(route('imports.mapping', $batch));
    }

    public function test_preview_flags_invalid_nip_and_date(): void
    {
        $service = app(EmployeeImportService::class);

        $this->assertTrue($service->previewCell('nip', '199001012015011001')['ok']);
        $this->assertFalse($service->previewCell('nip', '123')['ok']);
        $this->assertTrue($service->previewCell('date', '01-03-2018')['ok']);
        $this->assertFalse($service->previewCell('date', 'bukan tanggal')['ok']);
        $this->assertTrue($service->previewCell('date', '')['ok']);
    }

    public function test_cancel_marks_batch_and_deletes_file(): void
    {
        $this->upload($this->sampleRows());
        $batch = ImportBatch::firstOrFail();

        $this->post(route('imports.cancel', $batch))->assertRedirect(route('imports.index'));

        $this->assertSame('dibatalkan', $batch->fresh()->status);
        $this->assertFalse(Storage::disk('local')->exists($batch->stored_path));
        $this->get(route('imports.mapping', $batch))->assertRedirect(route('imports.index'));
    }

    public function test_excel_value_helpers(): void
    {
        $this->assertSame('2018-03-01', ExcelValue::parseDate(43160));
        $this->assertSame('2018-03-01', ExcelValue::parseDate('01-03-2018'));
        $this->assertSame('2018-03-01', ExcelValue::parseDate('1/3/2018'));
        $this->assertSame('2018-03-01', ExcelValue::parseDate('2018-03-01'));
        $this->assertNull(ExcelValue::parseDate('31-02-2018'));
        $this->assertNull(ExcelValue::parseDate('abc'));
        $this->assertNull(ExcelValue::parseDate(null));

        $this->assertSame('199001012015011001', ExcelValue::normalizeNip('1990 0101 2015 0110 01'));
        $this->assertSame('123', ExcelValue::normalizeNip(123));
        $this->assertTrue(ExcelValue::isValidNip('199001012015011001'));
        $this->assertFalse(ExcelValue::isValidNip('12345'));
    }
}
