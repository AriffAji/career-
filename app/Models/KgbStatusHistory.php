<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KgbStatusHistory extends Model
{
    protected $fillable = ['kgb_record_id', 'from_status', 'to_status', 'note', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(KgbRecord::class, 'kgb_record_id');
    }
}
