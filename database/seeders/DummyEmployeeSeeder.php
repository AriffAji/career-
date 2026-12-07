<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $units = OrganizationalUnit::factory(3)->create();

            $departments = $units->flatMap(
                fn ($unit) => Department::factory(2)->for($unit, 'organizationalUnit')->create()
            );

            for ($i = 0; $i < 20; $i++) {
                $department = $departments->random();

                $employee = Employee::factory()->create([
                    'organizational_unit_id' => $department->organizational_unit_id,
                    'department_id' => $department->id,
                ]);

                EmployeeRankHistory::create([
                    'employee_id' => $employee->id,
                    'rank_name' => $employee->rank_name,
                    'grade' => $employee->grade,
                    'effective_tmt' => $employee->rank_tmt,
                    'origin' => 'awal',
                ]);
            }
        });
    }
}
