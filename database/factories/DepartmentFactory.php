<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'name' => 'Jurusan '.fake()->unique()->words(2, true),
            'code' => strtoupper(fake()->unique()->lexify('J???')),
        ];
    }
}
