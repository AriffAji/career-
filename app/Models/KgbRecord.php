<?php

namespace App\Models;

use App\Enums\KgbStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class KgbRecord extends Model
{
    protected $fillable = [
        'employee_id', 'previous_record_id', 'basis_type', 'cycle_years', 'planned_tmt', 'effective_tmt', 'status',
        'rank_name_used', 'grade_used', 'service_years_used', 'service_months_used',
        'salary_table_id', 'old_salary', 'new_salary',
        'sk_number', 'sk_date', 'sk_document_id', 'notes', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'planned_tmt' => 'date',
            'effective_tmt' => 'date',
            'sk_date' => 'date',
            'verified_at' => 'datetime',
            'status' => KgbStatus::class,
            'old_salary' => 'decimal:2',
            'new_salary' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function previousRecord(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_record_id');
    }

    public function salaryTable(): BelongsTo
    {
        return $this->belongsTo(SalaryTable::class);
    }

    public function skDocument(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'sk_document_id');
    }

    public function postponements(): HasMany
    {
        return $this->hasMany(KgbPostponement::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(KgbStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(KgbNotification::class);
    }

    public function careerEvent(): HasOne
    {
        return $this->hasOne(EmployeeCareerEvent::class, 'kgb_record_id');
    }

        /** Keterlambatan administrasi: jadwal masih berjalan tetapi tanggalnya sudah lewat. */
    public function isOverdue(?CarbonInterface $today = null): bool
    {
        return $this->status->isOpen()
            && $this->planned_tmt->lt(CarbonImmutable::instance($today ?? now())->startOfDay());
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class)->latest('id');
    }
}
