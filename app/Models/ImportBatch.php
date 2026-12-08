<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    public const STATUS_PREVIEW = 'preview';
    public const STATUS_VALIDATED = 'tervalidasi';
    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'file_name', 'stored_path', 'file_hash', 'header_row', 'column_mapping', 'status',
        'total_rows', 'new_rows', 'changed_rows', 'unchanged_rows', 'error_rows', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'column_mapping' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    // public function isOpen(): bool
    // {
    //     return $this->status === self::STATUS_PREVIEW;
    // }

    public function stagingRows(): HasMany
    {
        return $this->hasMany(ImportStagingRow::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PREVIEW, self::STATUS_VALIDATED], true);
    }
}
