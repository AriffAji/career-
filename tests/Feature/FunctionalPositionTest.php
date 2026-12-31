<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\FunctionalPositionRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FunctionalPositionTest extends TestCase
{
    use RefreshDatabase;

    private Employee $e;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::set('local', Storage::build(['driver' => 'local', 'root' => sys_get_temp_dir().'/si-career-test-'.uniqid()]));
        $this->e = Employee::factory()->create(['position_name' => 'Asisten Ahli']);
        $this->e->positionHistories()->get()->each->delete();
        $this->actingAs(User::factory()->create());
    }

    private function finalize(array $data)
    {
        $this->post(route('employees.jabatan.store', $this->e), $data + ['new_position_name' => 'Lektor']);
        $record = FunctionalPositionRecord::firstOrFail();

        return $this->post(route('employees.jabatan.finalize', [$this->e, $record]), [
            'file' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
        ]);
    }

    public function test_finalize_updates_profile_history_and_timeline(): void
    {
        $this->finalize(['effective_tmt' => '2026-01-01', 'sk_number' => 'UJI/1', 'sk_date' => '2025-12-01'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Lektor', $this->e->fresh()->position_name);
        $this->assertSame(1, $this->e->positionHistories()->count());
        $this->assertSame(1, EmployeeCareerEvent::whereNotNull('functional_position_record_id')->count());
        $this->get(route('employees.position.show', $this->e))->assertOk();
    }

    public function test_incomplete_sk_is_rejected(): void
    {
        $this->finalize([])->assertSessionHasErrors('file');

        $this->assertSame('Asisten Ahli', $this->e->fresh()->position_name);
    }
}
