<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionRecordRequirement extends Model
{
    protected $fillable = ['promotion_record_id', 'promotion_requirement_id', 'name', 'is_done', 'done_at'];

    protected function casts(): array
    {
        return ['is_done' => 'boolean', 'done_at' => 'date'];
    }
}
