<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends Model
{
    public const CATEGORIES = [
        'sk_cpns' => 'SK CPNS',
        'sk_pns' => 'SK PNS',
        'sk_pangkat' => 'SK pangkat',
        'sk_kgb' => 'SK KGB',
        'penundaan' => 'Dokumen penundaan',
        'sk_jabatan' => 'SK jabatan',
        'pendidikan' => 'Dokumen pendidikan',
        'sk_pensiun' => 'SK pensiun',
        'lainnya' => 'Dokumen pendukung lainnya',
    ];

    protected $fillable = [
        'employee_id', 'category', 'title', 'document_number', 'document_date', 'description',
        'original_name', 'stored_path', 'mime', 'size', 'replaced_by_id', 'replaced_at',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'replaced_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** Hanya PDF dan gambar yang boleh dibuka langsung di browser. */
    public function previewable(): bool
    {
        return in_array(strtolower(pathinfo($this->stored_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true);
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1, ',', '.').' MB'
            : number_format(max($this->size, 1) / 1024, 0, ',', '.').' KB';
    }
}
