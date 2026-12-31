<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeCareerEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetirementProcessTest extends TestCase
{
    use RefreshDatabase;

    public function test_finalize_retires_employee_and_writes_timeline(): void
    {
        Storage::set('local', Storage::build(['driver' => 'local', 'root' => sys_get_temp_dir().'/si-career-test-'.uniqid()]));
        $this->actingAs(User::factory()->create());
        $e = Employee::factory()->create(['employment_status' => 'aktif']);
        $file = fn () => ['file' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')];

        $this->post(route('employees.retirement.start', $e))->assertSessionHasNoErrors();
        $this->post(route('employees.retirement.finalize', $e), $file())->assertSessionHasErrors('file');

        $this->put(route('employees.retirement.update', $e), [
            'effective_tmt' => '2026-01-01', 'sk_number' => 'UJI/1', 'sk_date' => '2025-12-01',
        ])->assertSessionHasNoErrors();
        $this->post(route('employees.retirement.finalize', $e), $file())->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('pensiun', $e->fresh()->employment_status);
        $this->assertSame(1, EmployeeCareerEvent::whereNotNull('retirement_record_id')->count());
        $this->get(route('employees.retirement.show', $e))->assertOk();
        $this->get(route('retirement.index'))->assertOk()->assertSee($e->full_name);
    }
}
