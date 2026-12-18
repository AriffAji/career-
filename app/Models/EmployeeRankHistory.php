<?php

namespace App\Models;

use App\Services\CareerTimelineService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeRankHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'rank_name', 'grade', 'effective_tmt',
        'promotion_record_id', 'origin',
    ];

    protected static function booted(): void
    {
        static::saved(fn (EmployeeRankHistory $history) => app(CareerTimelineService::class)->syncRankHistory($history));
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
