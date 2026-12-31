<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionStatusHistory extends Model
{
    protected $fillable = ['promotion_record_id', 'from_status', 'to_status', 'note'];
}
