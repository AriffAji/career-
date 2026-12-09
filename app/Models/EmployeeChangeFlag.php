<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeChangeFlag extends Model
{
    protected $fillable = [
        'employee_id', 'import_batch_id', 'field_name', 'old_value', 'new_value',
        'affects_calculation', 'status', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'affects_calculation' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
