<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KgbNotification extends Model
{
    protected $fillable = ['employee_id', 'kgb_record_id', 'type', 'schedule_tmt', 'notify_on', 'read_at', 'superseded_at'];

    protected function casts(): array
    {
        return [
            'schedule_tmt' => 'date',
            'notify_on' => 'date',
            'read_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(KgbRecord::class, 'kgb_record_id');
    }

        public function scopeActive($query)
    {
        return $query->whereNull('superseded_at');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('superseded_at')->whereNull('read_at');
    }

    public static function unreadCount(): int
    {
        return static::unread()->count();
    }
}
