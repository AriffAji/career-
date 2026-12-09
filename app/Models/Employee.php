<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'aktif';

    public const STATUSES = [
    'aktif' => 'Aktif',
    'pensiun' => 'Pensiun',
    'nonaktif' => 'Nonaktif',
    ];

    protected $fillable = [
        'nip', 'full_name', 'birth_place', 'birth_date', 'cpns_tmt', 'pns_tmt',
        'rank_name', 'grade', 'rank_tmt', 'service_years', 'service_months',
        'organizational_unit_id', 'department_id', 'position_name', 'position_level',
        'employment_status', 'retirement_date', 'source', 'last_import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'cpns_tmt' => 'date',
            'pns_tmt' => 'date',
            'rank_tmt' => 'date',
            'retirement_date' => 'date',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function rankHistories(): HasMany
    {
        return $this->hasMany(EmployeeRankHistory::class)->orderBy('effective_tmt');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('employment_status', self::STATUS_ACTIVE);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('nip', 'like', "%{$term}%")
            ->orWhere('full_name', 'like', "%{$term}%"));
    }

    public function isIncomplete(): bool
    {
        return is_null($this->pns_tmt) || blank($this->grade) || is_null($this->rank_tmt);
    }

    public function changeFlags(): HasMany
    {
        return $this->hasMany(EmployeeChangeFlag::class);
    }
}
