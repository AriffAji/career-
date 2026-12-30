<?php

namespace Tests\Feature;

use App\Enums\KgbStatus;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\GeneratedDocument;
use App\Models\KgbRecord;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class KgbDraftDocumentTest extends TestCase
{
    use RefreshDatabase;

    private string $storageRoot;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(PhpWord::class)) {
            $this->markTestSkipped('PHPWord belum terpasang (composer require phpoffice/phpword).');
        }

        $this->storageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'si-career-draft-'.uniqid();
        mkdir($this->storageRoot, 0777, true);
        config(['filesystems.disks.local.root' => $this->storageRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('local');
        if (isset($this->storageRoot)) {
            File::deleteDirectory($this->storageRoot);
        }
        foreach ($this->files as $f) {
            @unlink($f);
        }

        parent::tearDown();
    }

    private function docx(array $lines, string $ext = 'docx'): string
    {
        $word = new PhpWord;
        $section = $word->addSection();
        foreach ($lines as $line) {
            $section->addText($line);
        }
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tpl-uji-'.uniqid().'.'.$ext;
        IOFactory::createWriter($word, 'Word2007')->save($path);
        $this->files[] = $path;

        return $path;
    }

    private function template(array $lines = null, string $name = 'Draft Uji'): DocumentTemplate
    {
        $lines ??= ['Nama: ${nama_pegawai}', 'Golongan: ${golongan}', 'TMT: ${tmt_kgb_panjang}', 'Gaji: ${gaji_baru}', 'Lain: ${tidak_dikenal}'];

        return app(DocumentGenerationService::class)->registerTemplate($this->docx($lines), $name);
    }

    private function emp(array $override = []): Employee
    {
        $e = Employee::factory()->create(array_merge(
            ['employment_type' => 'PNS', 'employment_status' => 'aktif', 'pns_tmt' => '2018-03-01', 'full_name' => 'Pegawai Uji'], $override
        ));
        $e->rankHistories()->get()->each->delete();
        EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Penata Muda', 'grade' => 'III/a',
            'effective_tmt' => '2018-03-01', 'origin' => 'awal',
        ]);

        return $e;
    }

    private function rec(Employee $e, array $override = []): KgbRecord
    {
        return KgbRecord::create(array_merge([
            'employee_id' => $e->id, 'basis_type' => 'manual', 'cycle_years' => 2,
            'planned_tmt' => '2027-03-01', 'status' => KgbStatus::Upcoming->value,
        ], $override));
    }

    private function text(GeneratedDocument $g): string
    {
        $zip = new \ZipArchive;
        $zip->open(Storage::disk('local')->path($g->stored_path));
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        return $xml;
    }

    public function test_template_is_registered_privately_and_versions_replace_active_one(): void
    {
        $v1 = $this->template();
        $v2 = $this->template();

        $this->assertSame(1, $v1->version);
        $this->assertSame(2, $v2->version);
        $this->assertFalse($v1->fresh()->is_active);
        $this->assertTrue($v2->fresh()->is_active);
        $this->assertTrue(Storage::disk('local')->exists($v1->stored_path)); // versi lama tidak dihapus
        $this->assertStringNotContainsString('tpl-uji', $v2->stored_path);
        $this->assertContains('nama_pegawai', $v2->placeholders);
    }

    public function test_non_docx_and_corrupt_templates_are_rejected(): void
    {
        $svc = app(DocumentGenerationService::class);

        $txt = sys_get_temp_dir().DIRECTORY_SEPARATOR.'x-'.uniqid().'.txt';
        file_put_contents($txt, 'halo');
        $this->files[] = $txt;

        $bad = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rusak-'.uniqid().'.docx';
        file_put_contents($bad, 'bukan word');
        $this->files[] = $bad;

        foreach ([$txt, $bad] as $path) {
            try {
                $svc->registerTemplate($path, 'Uji');
                $this->fail('Seharusnya ditolak: '.$path);
            } catch (\InvalidArgumentException) {
            }
        }

        $this->assertSame(0, DocumentTemplate::count());
    }

    public function test_preview_classifies_used_unknown_and_missing_placeholders(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);
        $template = $this->template();

        $p = app(DocumentGenerationService::class)->preview($r, $template);

        $this->assertEqualsCanonicalizing(['nama_pegawai', 'golongan', 'tmt_kgb_panjang', 'gaji_baru'], $p['used']);
        $this->assertSame(['tidak_dikenal'], $p['unknown']);
        $this->assertSame(['gaji_baru'], $p['missing']); // snapshot gaji belum ada: tidak ditebak
        $this->assertSame('Pegawai Uji', $p['values']['nama_pegawai']);
        $this->assertSame('1 Maret 2027', $p['values']['tmt_kgb_panjang']);
    }

    public function test_rank_comes_from_the_date_of_the_kgb_not_the_current_rank(): void
    {
        $e = $this->emp();
        EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Penata Muda Tk. I', 'grade' => 'III/b',
            'effective_tmt' => '2029-04-01', 'origin' => 'kenaikan_pangkat',
        ]);
        $r = $this->rec($e);

        $p = app(DocumentGenerationService::class)->preview($r, $this->template());

        $this->assertSame('III/a', $p['values']['golongan']);
    }

    public function test_salary_is_formatted_when_snapshot_exists_and_missing_otherwise(): void
    {
        $e = $this->emp();
        $r = $this->rec($e, ['old_salary' => '2500000', 'new_salary' => '2785700', 'service_years_used' => 4, 'service_months_used' => 2]);

        $p = app(DocumentGenerationService::class)->preview($r, $this->template(['${gaji_lama} ${gaji_baru} ${masa_kerja_tahun} ${masa_kerja_bulan}']));

        $this->assertSame('2.500.000', $p['values']['gaji_lama']);
        $this->assertSame('2.785.700', $p['values']['gaji_baru']);
        $this->assertSame('4', $p['values']['masa_kerja_tahun']);
        $this->assertSame([], $p['missing']);
    }

    public function test_generate_fills_values_keeps_unknown_and_stores_privately(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);
        $template = $this->template();
        $templateBefore = md5_file(Storage::disk('local')->path($template->stored_path));

        $g = app(DocumentGenerationService::class)->generate($r, $template);

        $xml = $this->text($g);
        $this->assertStringContainsString('Pegawai Uji', $xml);
        $this->assertStringContainsString('III/a', $xml);
        $this->assertStringContainsString('1 Maret 2027', $xml);
        $this->assertStringContainsString('${tidak_dikenal}', $xml); // dibiarkan agar terlihat
        $this->assertStringNotContainsString('${nama_pegawai}', $xml);
        $this->assertStringNotContainsString('Pegawai-Uji', $g->stored_path);
        $this->assertSame($templateBefore, md5_file(Storage::disk('local')->path($template->stored_path))); // template utuh
        $this->assertSame('Pegawai Uji', $g->values['nama_pegawai']);
        $this->assertSame(['gaji_baru'], $g->missing);
    }

    public function test_special_characters_are_escaped(): void
    {
        $e = $this->emp(['full_name' => 'A & B <C>']);
        $r = $this->rec($e);

        $g = app(DocumentGenerationService::class)->generate($r, $this->template());

        $this->assertStringContainsString('A &amp; B &lt;C&gt;', $this->text($g));
    }

    public function test_generating_twice_keeps_both_files_as_history(): void
    {
        $r = $this->rec($this->emp());
        $template = $this->template();
        $svc = app(DocumentGenerationService::class);

        $a = $svc->generate($r, $template);
        $b = $svc->generate($r, $template);

        $this->assertNotSame($a->stored_path, $b->stored_path);
        $this->assertTrue(Storage::disk('local')->exists($a->stored_path));
        $this->assertTrue(Storage::disk('local')->exists($b->stored_path));
        $this->assertSame(2, GeneratedDocument::count());
        $this->assertCount(2, $r->generatedDocuments);
    }

    public function test_generate_moves_early_status_to_draft_and_never_goes_backwards(): void
    {
        $e = $this->emp();
        $early = $this->rec($e);
        $later = $this->rec($e, ['planned_tmt' => '2029-03-01', 'status' => KgbStatus::DalamProses->value]);
        $template = $this->template();
        $svc = app(DocumentGenerationService::class);

        $svc->generate($early, $template);
        $svc->generate($later, $template);

        $this->assertSame(KgbStatus::DraftDibuat, $early->fresh()->status);
        $this->assertSame('draft_dibuat', $early->statusHistories()->get()->last()->to_status);
        $this->assertSame(KgbStatus::DalamProses, $later->fresh()->status);
    }

    public function test_generate_saves_rank_snapshot_but_not_invented_salary(): void
    {
        $r = $this->rec($this->emp());

        app(DocumentGenerationService::class)->generate($r, $this->template());

        $r->refresh();
        $this->assertSame('III/a', $r->grade_used);
        $this->assertNull($r->new_salary);
        $this->assertNull($r->service_years_used);
    }

    public function test_inactive_template_and_cancelled_record_are_refused(): void
    {
        $r = $this->rec($this->emp());
        $old = $this->template();
        $this->template(); // versi baru menonaktifkan yang lama
        $svc = app(DocumentGenerationService::class);

        try {
            $svc->generate($r, $old->fresh());
            $this->fail('Template tidak aktif seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException) {
        }

        $cancelled = $this->rec($this->emp(), ['status' => KgbStatus::Dibatalkan->value]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $svc->generate($cancelled, DocumentTemplate::where('is_active', true)->first());
    }

    public function test_guest_cannot_use_draft_pages(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);

        $this->get(route('employees.kgb.draft', [$e, $r]))->assertRedirect(route('login'));
        $this->post(route('employees.kgb.draft.generate', [$e, $r]), [])->assertRedirect(route('login'));
    }

    public function test_draft_page_shows_empty_state_then_preview_and_warnings(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);
        $this->actingAs(User::factory()->create());

        $this->get(route('employees.kgb.draft', [$e, $r]))->assertOk()->assertSee('Belum ada template');

        $this->template();
        $this->get(route('employees.kgb.draft', [$e, $r]))
            ->assertOk()
            ->assertSee('Pratinjau nilai')
            ->assertSee('Pegawai Uji')
            ->assertSee('tidak_dikenal')
            ->assertSee('belum ditandai terverifikasi')
            ->assertSee('Buat draft DOCX');
    }

    public function test_generate_and_download_through_the_web(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);
        $template = $this->template();
        $this->actingAs(User::factory()->create());

        $this->post(route('employees.kgb.draft.generate', [$e, $r]), ['template_id' => $template->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $g = GeneratedDocument::firstOrFail();
        $this->get(route('employees.kgb.draft.download', [$e, $r, $g]))->assertOk()->assertDownload();
        $this->get(route('employees.kgb.draft', [$e, $r]))->assertSee('Unduh');
    }

    public function test_generate_requires_a_template_and_rejects_unknown_id(): void
    {
        $e = $this->emp();
        $r = $this->rec($e);
        $this->actingAs(User::factory()->create());

        $this->post(route('employees.kgb.draft.generate', [$e, $r]), [])->assertSessionHasErrors('template_id');
        $this->post(route('employees.kgb.draft.generate', [$e, $r]), ['template_id' => 9999])->assertSessionHasErrors('template_id');
        $this->assertSame(0, GeneratedDocument::count());
    }

    public function test_other_employees_records_and_documents_are_not_reachable(): void
    {
        $a = $this->emp();
        $b = $this->emp();
        $r = $this->rec($a);
        $template = $this->template();
        $g = app(DocumentGenerationService::class)->generate($r, $template);
        $this->actingAs(User::factory()->create());

        $this->get(route('employees.kgb.draft', [$b, $r]))->assertNotFound();
        $this->get(route('employees.kgb.draft.download', [$b, $r, $g]))->assertNotFound();
    }

    public function test_cancelled_record_has_no_draft_page(): void
    {
        $e = $this->emp();
        $r = $this->rec($e, ['status' => KgbStatus::Dibatalkan->value]);

        $this->actingAs(User::factory()->create())->get(route('employees.kgb.draft', [$e, $r]))->assertNotFound();
    }

    public function test_template_command_registers_and_reports_problems(): void
    {
        $path = $this->docx(['${nama_pegawai} ${nip} ${tidak_dikenal}']);

        $this->artisan('kgb:template-add', ['file' => $path, '--name' => 'Draft Perintah'])->assertExitCode(0);
        $this->assertSame(1, DocumentTemplate::where('name', 'Draft Perintah')->count());

        $this->artisan('kgb:template-add', ['file' => '/tidak/ada.docx'])->assertExitCode(1);
    }
}
