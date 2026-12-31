<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractDecision extends Model
{
    protected $fillable = ['employee_id', 'previous_end', 'new_end', 'note'];

    protected function casts(): array
    {
        return ['previous_end' => 'date', 'new_end' => 'date'];
    }
}
