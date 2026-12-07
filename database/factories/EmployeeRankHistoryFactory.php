<?php

namespace Database\Factories;

use App\Models\EmployeeRankHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeRankHistory>
 */
class EmployeeRankHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => \App\Models\Employee::factory(),
            'rank_name' => 'Penata Muda',
            'grade' => 'III/a',
            'effective_tmt' => fake()->date(),
            'origin' => 'awal',
        ];
    }
}
