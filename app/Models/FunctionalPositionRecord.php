<?php

namespace App\Models;

use App\Enums\PromotionStatus;
use Illuminate\Database\Eloquent\Model;

class FunctionalPositionRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_tmt' => 'date', 'sk_date' => 'date', 'applied_at' => 'datetime',
            'checklist' => 'array', 'status_log' => 'array', 'status' => PromotionStatus::class,
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
