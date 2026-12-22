<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KgbPostponement extends Model
{
    protected $fillable = [
        'employee_id', 'kgb_record_id', 'resulting_record_id', 'original_tmt', 'postponed_tmt',
        'duration_months', 'reason', 'decision_number', 'decision_date', 'document_id', 'notes',
    ];

    protected function casts(): array
    {
        return ['original_tmt' => 'date', 'postponed_tmt' => 'date', 'decision_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(KgbRecord::class, 'kgb_record_id');
    }

    public function resultingRecord(): BelongsTo
    {
        return $this->belongsTo(KgbRecord::class, 'resulting_record_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'document_id');
    }

    public function careerEvent(): HasOne
    {
        return $this->hasOne(EmployeeCareerEvent::class, 'kgb_postponement_id');
    }
}
