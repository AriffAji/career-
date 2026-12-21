<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelinePrintTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): Employee
    {
        $e = Employee::factory()->create([
            'employment_type' => 'PNS', 'cpns_tmt' => '2018-01-01', 'pns_tmt' => '2019-03-01',
        ]);
        EmployeeRankHistory::forceCreate([
            'employee_id' => $e->id, 'rank_name' => 'Penata Muda', 'grade' => 'III/a',
            'effective_tmt' => '2019-03-01', 'origin' => 'kenaikan_pangkat',
        ]);

        return $e;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $e = $this->employee();

        $this->get(route('employees.timeline.print', $e))->assertRedirect(route('login'));
        $this->get(route('employees.timeline.pdf', $e))->assertRedirect(route('login'));
    }

    public function test_print_page_shows_employee_and_all_events(): void
    {
        $e = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.print', $e))
            ->assertOk()
            ->assertSee('Riwayat Karier Pegawai')
            ->assertSee($e->full_name)
            ->assertSee($e->nip)
            ->assertSee('Pengangkatan sebagai CPNS')
            ->assertSee('Kenaikan pangkat menjadi');
    }

    public function test_print_page_respects_category_filter(): void
    {
        $e = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.print', ['employee' => $e->id, 'category' => 'pangkat']))
            ->assertOk()
            ->assertSee('Kenaikan pangkat menjadi')
            ->assertDontSee('Pengangkatan sebagai CPNS');
    }

    public function test_print_page_respects_year_filter_and_shows_empty_state(): void
    {
        $e = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.print', ['employee' => $e->id, 'year' => 2000]))
            ->assertOk()
            ->assertSee('Tidak ada peristiwa untuk filter ini.');
    }

    public function test_print_page_respects_order(): void
    {
        $e = $this->employee();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('employees.timeline.print', ['employee' => $e->id, 'order' => 'asc']))
            ->assertSeeInOrder(['Pengangkatan sebagai CPNS', 'Pengangkatan sebagai PNS']);

        $this->actingAs($user)
            ->get(route('employees.timeline.print', ['employee' => $e->id, 'order' => 'desc']))
            ->assertSeeInOrder(['Pengangkatan sebagai PNS', 'Pengangkatan sebagai CPNS']);
    }

    public function test_invalid_filter_is_rejected(): void
    {
        $e = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.print', ['employee' => $e->id, 'category' => 'ngawur']))
            ->assertSessionHasErrors('category');
    }

    public function test_pdf_is_downloaded_as_real_pdf(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('DomPDF belum terpasang.');
        }

        $e = $this->employee();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('employees.timeline.pdf', $e));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
