<?php

namespace App\Models;

use App\Services\CareerTimelineService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePositionHistory extends Model
{
    protected $fillable = [
        'employee_id', 'position_name', 'position_level', 'effective_tmt',
        'functional_position_record_id', 'origin',
    ];

    protected static function booted(): void
    {
        static::saved(fn (EmployeePositionHistory $record) => app(CareerTimelineService::class)->syncPositionHistory($record));
    }

    protected function casts(): array
    {
        return ['effective_tmt' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
