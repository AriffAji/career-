<?php

namespace App\Models;

use App\Services\CareerTimelineService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEducation extends Model
{
    protected $table = 'employee_educations';

    protected $fillable = ['employee_id', 'level', 'study_program', 'graduation_year', 'origin'];

    protected static function booted(): void
    {
        static::saved(fn (EmployeeEducation $record) => app(CareerTimelineService::class)->syncEducation($record));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
