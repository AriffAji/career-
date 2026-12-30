<?php

namespace App\Models;

use App\Services\CareerTimelineService;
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

    public const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    public const TYPES = ['PNS' => 'PNS', 'PPPK' => 'PPPK'];

    protected $fillable = [
        'nip', 'full_name', 'birth_place', 'birth_date', 'gender', 'cpns_tmt', 'pns_tmt',
        'rank_name', 'grade', 'rank_tmt', 'service_years', 'service_months',
        'organizational_unit_id', 'department_id', 'position_name', 'position_level',
        'employment_status', 'employment_type', 'retirement_date', 'source', 'last_import_batch_id',
    ];

    protected static function booted(): void
    {
        // Peristiwa CPNS/PNS pada Career Timeline mengikuti data induk secara otomatis.
        static::saved(function (Employee $employee) {
            if ($employee->wasRecentlyCreated || $employee->wasChanged(['cpns_tmt', 'pns_tmt', 'employment_type'])) {
                app(CareerTimelineService::class)->syncMaster($employee);
            }
        });
    }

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

    public function positionHistories(): HasMany
    {
        return $this->hasMany(EmployeePositionHistory::class)->orderBy('effective_tmt');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class)->orderBy('graduation_year');
    }

    public function changeFlags(): HasMany
    {
        return $this->hasMany(EmployeeChangeFlag::class);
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
        // PPPK tidak memiliki TMT PNS, jadi tidak dianggap kurang lengkap karenanya.
        $needsPnsTmt = $this->employment_type !== 'PPPK';

        return ($needsPnsTmt && is_null($this->pns_tmt)) || blank($this->grade) || is_null($this->rank_tmt);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\EmployeeDocument::class);
    }

    public function kgbRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\KgbRecord::class)->orderBy('planned_tmt');
    }

    public function promotionRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PromotionRecord::class)->orderByDesc('planned_tmt');
    }
}
