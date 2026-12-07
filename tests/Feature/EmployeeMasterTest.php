<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeRankHistory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_be_created_with_relations(): void
    {
        $employee = Employee::factory()->create();

        $this->assertNotNull($employee->organizationalUnit);
        $this->assertNotNull($employee->department);
        $this->assertDatabaseHas('employees', ['nip' => $employee->nip]);
    }

    public function test_nip_must_be_unique(): void
    {
        $first = Employee::factory()->create();

        $this->expectException(QueryException::class);
        Employee::factory()->create(['nip' => $first->nip]);
    }

    public function test_employee_can_have_incomplete_data(): void
    {
        $employee = Employee::create(['nip' => '199001012015011001', 'full_name' => 'Dummy Tanpa TMT']);

        $this->assertNull($employee->pns_tmt);
        $this->assertSame('aktif', $employee->fresh()->employment_status);
    }

    public function test_rank_histories_are_ordered_by_tmt(): void
    {
        $employee = Employee::factory()->create();
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'grade' => 'III/b', 'effective_tmt' => '2022-04-01']);
        EmployeeRankHistory::factory()->create(['employee_id' => $employee->id, 'grade' => 'III/a', 'effective_tmt' => '2018-03-01']);

        $this->assertSame(['III/a', 'III/b'], $employee->rankHistories->pluck('grade')->all());
    }

    public function test_employee_with_history_cannot_be_deleted(): void
    {
        $history = EmployeeRankHistory::factory()->create();

        $this->expectException(QueryException::class);
        $history->employee->delete();
    }

    public function test_deleting_department_does_not_delete_employee(): void
    {
        $employee = Employee::factory()->create();
        Department::find($employee->department_id)->delete();

        $this->assertNull($employee->fresh()->department_id);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_search_scope_matches_nip_and_name(): void
    {
        Employee::factory()->create(['nip' => '199001012015011001', 'full_name' => 'Budi Dummy']);
        Employee::factory()->create(['nip' => '199002022016022002', 'full_name' => 'Sari Dummy']);

        $this->assertCount(1, Employee::search('Budi')->get());
        $this->assertCount(1, Employee::search('199002')->get());
        $this->assertCount(2, Employee::search(null)->get());
    }
}
