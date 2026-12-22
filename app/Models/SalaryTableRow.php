<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryTableRow extends Model
{
    protected $fillable = ['salary_table_id', 'grade', 'service_years', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function salaryTable(): BelongsTo
    {
        return $this->belongsTo(SalaryTable::class);
    }
}
