<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PositionNeed extends Model
{
    protected $fillable = ['department_id', 'position_name', 'position_level', 'required_count', 'notes'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function filledCount(): int
    {
        return Employee::where('employment_status', 'aktif')
            ->where('department_id', $this->department_id)
            ->where('position_name', $this->position_name)
            ->when($this->position_level, fn ($q, $level) => $q->where('position_level', $level))
            ->count();
    }
}
