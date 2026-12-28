<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /** Menyamakan penulisan golongan: "iii / A" dan "III/a" menjadi "III/a". */
    public static function normalizeGrade(string $grade): string
    {
        $clean = preg_replace('/\s+/', '', trim($grade));

        if (str_contains($clean, '/')) {
            [$roman, $letter] = explode('/', $clean, 2);

            return strtoupper($roman).'/'.strtolower($letter);
        }

        return $clean;
    }

    protected function grade(): Attribute
    {
        return Attribute::make(set: fn ($value) => self::normalizeGrade((string) $value));
    }
}
