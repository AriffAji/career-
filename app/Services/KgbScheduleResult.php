<?php

namespace App\Services;

use App\Models\KgbRecord;
use Carbon\CarbonImmutable;

final class KgbScheduleResult
{
    public function __construct(
        public readonly ?CarbonImmutable $date,        // jadwal KGB berikutnya (null jika tidak bisa dihitung)
        public readonly ?string $basis,                // tmt_pns | kgb_sebelumnya | penundaan | jadwal_berjalan
        public readonly ?KgbRecord $fromRecord,        // catatan KGB yang menjadi dasar hitungan
        public readonly ?KgbRecord $openRecord,        // jadwal yang sudah ada dan belum selesai
        public readonly bool $needsVerification,       // true = jangan dipercaya otomatis
        public readonly ?string $reason,               // penjelasan untuk administrator
        public readonly bool $overdue,                 // tanggal jadwal sudah lewat tetapi belum terealisasi
        public readonly int $cycleYears,
    ) {}
}
