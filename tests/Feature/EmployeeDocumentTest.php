<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;


class EmployeeDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'category' => 'sk_pangkat',
            'title' => 'SK Pangkat III/a',
            'document_number' => '123/SK/2019',
            'document_date' => '2019-03-01',
            'file' => UploadedFile::fake()->create('sk-pangkat.pdf', 200, 'application/pdf'),
        ], $override);
    }

    private function upload(Employee $e, array $override = []): EmployeeDocument
    {
        $response = $this->actingAs(User::factory()->create())
            ->post(route('employees.documents.store', $e), $this->payload($override));

        $response->assertRedirect(route('employees.documents.index', $e));
        $response->assertSessionHasNoErrors();

        return EmployeeDocument::where('employee_id', $e->id)->latest('id')->firstOrFail();
    }

    private string $storageRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // Folder sementara di luar proyek, supaya tidak terkena izin storage\framework\testing.
        $this->storageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'si-career-test-'.uniqid();
        mkdir($this->storageRoot, 0777, true);

        config(['filesystems.disks.local.root' => $this->storageRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('local');
        \Illuminate\Support\Facades\File::deleteDirectory($this->storageRoot);

        parent::tearDown();
    }

    public function test_guest_cannot_open_or_upload_documents(): void
    {
        $e = Employee::factory()->create();

        $this->get(route('employees.documents.index', $e))->assertRedirect(route('login'));
        $this->post(route('employees.documents.store', $e), $this->payload())->assertRedirect(route('login'));
    }

    public function test_upload_valid_pdf_is_stored_privately_with_random_name(): void
    {
        $e = Employee::factory()->create();
        $doc = $this->upload($e);

        $this->assertTrue(Storage::disk('local')->exists($doc->stored_path));
        $this->assertSame('sk-pangkat.pdf', $doc->original_name);
        $this->assertStringNotContainsString('sk-pangkat', $doc->stored_path);
        $this->assertSame('sk_pangkat', $doc->category);
    }

    public function test_invalid_extension_is_rejected(): void
    {
        $e = Employee::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('employees.documents.store', $e), $this->payload([
                'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, EmployeeDocument::count());
    }

    public function test_file_over_10mb_is_rejected(): void
    {
        $e = Employee::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('employees.documents.store', $e), $this->payload([
                'file' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('file');
    }

    public function test_missing_category_and_title_are_rejected(): void
    {
        $e = Employee::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('employees.documents.store', $e), $this->payload(['category' => '', 'title' => '']))
            ->assertSessionHasErrors(['category', 'title']);
    }

    public function test_download_returns_original_filename(): void
    {
        $e = Employee::factory()->create();
        $doc = $this->upload($e);

        $this->get(route('employees.documents.download', [$e, $doc]))
            ->assertOk()
            ->assertDownload('sk-pangkat.pdf');
    }

    public function test_guest_cannot_download(): void
    {
        $e = Employee::factory()->create();
        $doc = EmployeeDocument::forceCreate([
            'employee_id' => $e->id,
            'category' => 'sk_pangkat',
            'title' => 'SK',
            'original_name' => 'sk.pdf',
            'stored_path' => 'employee-documents/'.$e->id.'/dummy.pdf',
            'mime' => 'application/pdf',
            'size' => 1024,
        ]);

        $this->get(route('employees.documents.download', [$e, $doc]))
            ->assertRedirect(route('login'));
    }

    public function test_document_of_another_employee_returns_404(): void
    {
        $a = Employee::factory()->create();
        $b = Employee::factory()->create();
        $doc = $this->upload($a);

        $this->get(route('employees.documents.download', [$b, $doc]))->assertNotFound();
        $this->get(route('employees.documents.preview', [$b, $doc]))->assertNotFound();
    }

    public function test_docx_cannot_be_previewed_but_can_be_downloaded(): void
    {
        $e = Employee::factory()->create();
        $doc = $this->upload($e, [
            'file' => UploadedFile::fake()->create('surat.docx', 50,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);

        $this->get(route('employees.documents.preview', [$e, $doc]))->assertNotFound();
        $this->get(route('employees.documents.download', [$e, $doc]))->assertOk();
    }

    public function test_replace_keeps_old_row_and_old_file_as_history(): void
    {
        $e = Employee::factory()->create();
        $old = $this->upload($e);

        $this->post(route('employees.documents.replace', [$e, $old]), [
            'file' => UploadedFile::fake()->create('sk-revisi.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $old->refresh();
        $new = EmployeeDocument::findOrFail($old->replaced_by_id);

        $this->assertNotNull($old->replaced_at);
        $this->assertSame($old->title, $new->title);
        $this->assertSame($old->category, $new->category);
        $this->assertTrue(Storage::disk('local')->exists($old->stored_path));
        $this->assertTrue(Storage::disk('local')->exists($new->stored_path));
        $this->assertSame(2, EmployeeDocument::where('employee_id', $e->id)->count());
    }

    public function test_already_replaced_document_cannot_be_replaced_again(): void
    {
        $e = Employee::factory()->create();
        $old = $this->upload($e);

        $file = fn () => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');
        $this->post(route('employees.documents.replace', [$e, $old]), ['file' => $file()]);
        $this->post(route('employees.documents.replace', [$e, $old->fresh()]), ['file' => $file()])->assertStatus(409);
    }

    public function test_documents_page_lists_active_and_history(): void
    {
        $e = Employee::factory()->create();
        $old = $this->upload($e);
        $this->post(route('employees.documents.replace', [$e, $old]), [
            'file' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf'),
        ]);

        $this->get(route('employees.documents.index', $e))
            ->assertOk()
            ->assertSee('baru.pdf')
            ->assertSee('Riwayat file yang sudah diganti');
    }
}
