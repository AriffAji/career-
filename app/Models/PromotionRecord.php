<?php

namespace App\Models;

use App\Enums\PromotionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRecord extends Model
{
    protected $fillable = [
        'employee_id', 'planned_tmt', 'effective_tmt', 'status',
        'old_rank_name', 'old_grade', 'new_rank_name', 'new_grade',
        'sk_number', 'sk_date', 'sk_document_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_tmt' => 'date',
            'effective_tmt' => 'date',
            'sk_date' => 'date',
            'status' => PromotionStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function skDocument(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'sk_document_id');
    }
}
