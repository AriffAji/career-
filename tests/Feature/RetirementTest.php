<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Services\RetirementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetirementTest extends TestCase
{
    use RefreshDatabase;

    private function emp(array $data): Employee
    {
        return Employee::factory()->create($data + [
            'birth_date' => '1968-05-10', 'position_level' => null,
            'employment_type' => 'PNS', 'employment_status' => 'aktif',
        ]);
    }

    public function test_age_depends_on_position(): void
    {
        $service = app(RetirementService::class);
        $date = fn ($position) => $service->estimate($this->emp(['position_name' => $position]))['date']->toDateString();

        $this->assertSame('2026-06-01', $date('Arsiparis Ahli Muda'));
        $this->assertSame('2028-06-01', $date('Arsiparis Ahli Madya'));
        $this->assertSame('2033-06-01', $date('Lektor Kepala'));
        $this->assertSame('2038-06-01', $date('Profesor'));
    }

    public function test_pppk_extension_and_page(): void
    {
        $this->travelTo('2026-12-31');
        $this->actingAs(User::factory()->create());
        $e = $this->emp(['employment_type' => 'PPPK', 'cpns_tmt' => '2022-03-01', 'position_name' => 'Arsiparis Terampil']);

        $this->get(route('retirement.index'))->assertOk()->assertSee('Apakah ada pembaharuan?');
        $this->post(route('retirement.contract', $e), ['extend' => 1])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('2032-02-29', app(RetirementService::class)->estimate($e)['date']->toDateString());
    }
}
