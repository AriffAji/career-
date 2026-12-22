<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryTable extends Model
{
    protected $fillable = ['name', 'version', 'regulation_reference', 'effective_from', 'effective_to', 'source_file'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(SalaryTableRow::class);
    }
}
