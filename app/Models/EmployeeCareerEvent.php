<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeCareerEvent extends Model
{
    /** Kategori linimasa (Modul 3) beserta warna tampilan yang tenang. */
    public const CATEGORIES = [
        'cpns' => ['label' => 'Pengangkatan CPNS/PPPK', 'dot' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-700 ring-sky-200'],
        'pns' => ['label' => 'Pengangkatan PNS', 'dot' => 'bg-sky-600', 'badge' => 'bg-sky-50 text-sky-700 ring-sky-200'],
        'kgb' => ['label' => 'KGB', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'kgb_penundaan' => ['label' => 'Penundaan KGB', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700 ring-amber-200'],
        'pangkat' => ['label' => 'Pangkat / golongan', 'dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
        'jabatan_fungsional' => ['label' => 'Kenaikan jabatan fungsional', 'dot' => 'bg-violet-500', 'badge' => 'bg-violet-50 text-violet-700 ring-violet-200'],
        'perpindahan_jabatan' => ['label' => 'Jabatan', 'dot' => 'bg-violet-400', 'badge' => 'bg-violet-50 text-violet-700 ring-violet-200'],
        'mutasi' => ['label' => 'Mutasi', 'dot' => 'bg-slate-500', 'badge' => 'bg-slate-100 text-slate-700 ring-slate-200'],
        'pendidikan' => ['label' => 'Pendidikan', 'dot' => 'bg-teal-500', 'badge' => 'bg-teal-50 text-teal-700 ring-teal-200'],
        'pensiun' => ['label' => 'Pensiun', 'dot' => 'bg-slate-700', 'badge' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    ];

    protected $fillable = [
        'employee_id', 'category', 'event_date', 'date_precision', 'title', 'description', 'detail',
        'origin', 'dedupe_key',
        'rank_history_id', 'position_history_id', 'education_id',
        'kgb_record_id', 'kgb_postponement_id', 'promotion_record_id',
        'functional_position_record_id', 'retirement_record_id',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'detail' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function displayDate(): string
    {
        return $this->date_precision === 'year'
            ? (string) $this->event_date->year
            : $this->event_date->format('d-m-Y');
    }

    /** Tautan ke data asal peristiwa, bila ada. Sumber modul lain ditambahkan di Hari 14. */
    public function sourceUrl(): ?string
    {
        if ($this->retirement_record_id) {
            return route('employees.retirement.show', $this->employee_id);
        }
        if ($this->functional_position_record_id) {
            return route('employees.jabatan.show', [$this->employee_id, $this->functional_position_record_id]);
        }
        if ($this->promotion_record_id) {
            return route('employees.promotion.record.show', [$this->employee_id, $this->promotion_record_id]);
        }
        if ($this->rank_history_id || $this->position_history_id || $this->education_id) {
            return route('employees.show', ['employee' => $this->employee_id, 'tab' => 'riwayat']);
        }

        return null;
    }

    /** Nama sumber transaksi untuk label tombol, bila ada. */
    public function sourceLabel(): ?string
    {
        return match (true) {
            (bool) $this->retirement_record_id => 'Pengurusan pensiun',
            (bool) $this->promotion_record_id => 'Pengurusan kenaikan pangkat',
            (bool) $this->functional_position_record_id => 'Pengurusan kenaikan jabatan',
            (bool) $this->rank_history_id => 'Riwayat pangkat',
            (bool) $this->position_history_id => 'Riwayat jabatan',
            (bool) $this->education_id => 'Data pendidikan',
            default => null,
        };
    }
}
