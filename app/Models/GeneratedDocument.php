<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedDocument extends Model
{
    protected $fillable = [
        'employee_id', 'kgb_record_id', 'document_template_id', 'stored_path', 'size', 'values', 'missing', 'generated_at',
    ];

    protected function casts(): array
    {
        return ['values' => 'array', 'missing' => 'array', 'generated_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(KgbRecord::class, 'kgb_record_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }
}
