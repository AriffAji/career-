<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentTemplate extends Model
{
    protected $fillable = ['name', 'type', 'version', 'original_name', 'stored_path', 'is_active', 'placeholders'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'placeholders' => 'array'];
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class);
    }

    public function label(): string
    {
        return $this->name.' (versi '.$this->version.')';
    }
}
