<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        $pns = fake()->dateTimeBetween('2005-01-01', '2022-12-31');
        $unit = OrganizationalUnit::factory();

        return [
            'nip' => fake()->unique()->numerify('##################'),
            'full_name' => fake()->name(),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('1965-01-01', '1998-12-31')->format('Y-m-d'),
            'cpns_tmt' => (clone $pns)->modify('-1 year')->format('Y-m-d'),
            'pns_tmt' => $pns->format('Y-m-d'),
            'rank_name' => 'Penata Muda',
            'grade' => 'III/a',
            'rank_tmt' => $pns->format('Y-m-d'),
            'organizational_unit_id' => $unit,
            'department_id' => Department::factory()->for($unit, 'organizationalUnit'),
            'position_name' => 'Dosen',
            'position_level' => 'Asisten Ahli',
            'employment_status' => 'aktif',
            'source' => 'manual',
        ];
    }
}
