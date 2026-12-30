<?php

namespace App\Enums;

enum PromotionStatus: string
{
    case Direncanakan = 'direncanakan';
    case MenyiapkanBerkas = 'menyiapkan_berkas';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Direncanakan => 'Direncanakan',
            self::MenyiapkanBerkas => 'Menyiapkan berkas',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Rencana yang masih berjalan. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_values(array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s->isOpen())));
    }
}
