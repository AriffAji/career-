<?php

namespace App\Observers;

use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeRankHistory;
use App\Services\CareerTimelineService;
use Illuminate\Database\Eloquent\Model;

class CareerTimelineObserver
{
    public function __construct(private CareerTimelineService $timeline) {}

    public function saved(Model $model): void
    {
        match (true) {
            $model instanceof Employee => $this->employeeSaved($model),
            $model instanceof EmployeeRankHistory => $this->timeline->syncRankHistory($model),
            $model instanceof EmployeePositionHistory => $this->timeline->syncPositionHistory($model),
            $model instanceof EmployeeEducation => $this->timeline->syncEducation($model),
            default => null,
        };
    }

    public function deleting(Model $model): void
    {
        match (true) {
            $model instanceof EmployeeRankHistory => $this->timeline->forgetSource('rank_history_id', $model->id),
            $model instanceof EmployeePositionHistory => $this->timeline->forgetSource('position_history_id', $model->id),
            $model instanceof EmployeeEducation => $this->timeline->forgetSource('education_id', $model->id),
            default => null,
        };
    }

    private function employeeSaved(Employee $employee): void
    {
        if ($employee->wasRecentlyCreated || $employee->wasChanged(['cpns_tmt', 'pns_tmt', 'employment_type'])) {
            $this->timeline->syncMaster($employee);
        }
    }
}
