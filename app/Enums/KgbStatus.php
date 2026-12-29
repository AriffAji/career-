<?php

namespace App\Enums;

enum KgbStatus: string
{
    case Upcoming = 'upcoming';
    case PerluPersiapan = 'perlu_persiapan';
    case MenungguDokumen = 'menunggu_dokumen';
    case SiapDiproses = 'siap_diproses';
    case DraftDibuat = 'draft_dibuat';
    case DalamProses = 'dalam_proses';
    case Ditunda = 'ditunda';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::PerluPersiapan => 'Perlu persiapan',
            self::MenungguDokumen => 'Menunggu dokumen',
            self::SiapDiproses => 'Siap diproses',
            self::DraftDibuat => 'Draft dibuat',
            self::DalamProses => 'Dalam proses',
            self::Ditunda => 'Ditunda',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan / dikoreksi',
        };
    }

    /** Jadwal yang masih berjalan (belum selesai, ditunda, atau dibatalkan). */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Selesai, self::Ditunda, self::Dibatalkan], true);
    }
}
