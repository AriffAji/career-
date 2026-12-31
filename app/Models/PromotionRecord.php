<?php

namespace App\Models;

use App\Enums\PromotionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionRecord extends Model
{
    protected $fillable = [
        'employee_id', 'planned_tmt', 'effective_tmt', 'status',
        'old_rank_name', 'old_grade', 'new_rank_name', 'new_grade',
        'sk_number', 'sk_date', 'sk_document_id', 'notes',
    ];

    protected static function booted(): void
    {
        static::created(function (PromotionRecord $record) {
            $record->copyActiveRequirements();
            $record->statusHistories()->create(['to_status' => $record->status->value]);
        });
    }

    /** Menambahkan persyaratan aktif yang belum ada; centang lama tidak diubah. */
    public function copyActiveRequirements(): void
    {
        foreach (PromotionRequirement::where('is_active', true)->orderBy('id')->get() as $item) {
            $this->requirements()->firstOrCreate(['promotion_requirement_id' => $item->id], ['name' => $item->name]);
        }
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(PromotionRecordRequirement::class)->orderBy('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(PromotionStatusHistory::class)->orderByDesc('id');
    }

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
