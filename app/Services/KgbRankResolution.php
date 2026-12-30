<?php

namespace App\Services;

use App\Models\EmployeeRankHistory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class KgbRankResolution
{
    /**
     * @param  Collection<int, EmployeeRankHistory>  $changesInWindow
     * @param  Collection<int, EmployeeRankHistory>  $ignoredLater
     */
    public function __construct(
        public readonly ?string $rankName,
        public readonly ?string $grade,
        public readonly ?EmployeeRankHistory $history,   // riwayat pangkat yang dipakai
        public readonly CarbonImmutable $asOf,           // tanggal efektif KGB
        public readonly CarbonImmutable $windowStart,
        public readonly int $windowYears,
        public readonly Collection $changesInWindow,
        public readonly Collection $ignoredLater,        // kenaikan setelah tanggal efektif (tidak dipakai)
        public readonly bool $needsVerification,
        public readonly ?string $reason,
    ) {}

    public function changedInWindow(): bool
    {
        return $this->changesInWindow->isNotEmpty();
    }

    /** Catatan singkat untuk administrator (dipakai draft KGB nanti). */
    public function notes(): array
    {
        $notes = [];

        if ($this->needsVerification) {
            $notes[] = $this->reason;
        }
        if ($this->changedInWindow()) {
            $notes[] = 'Ada perubahan pangkat dalam '.$this->windowYears.' tahun sebelum '.$this->asOf->format('d-m-Y')
                .': '.$this->changesInWindow
                    ->map(fn ($h) => $h->grade.' (TMT '.$h->effective_tmt->format('d-m-Y').')')->implode(', ')
                .'. Periksa golongan yang digunakan.';
        }
        if ($this->ignoredLater->isNotEmpty()) {
            $notes[] = 'Kenaikan pangkat setelah tanggal efektif tidak dipakai: '
                .$this->ignoredLater->map(fn ($h) => $h->grade.' (TMT '.$h->effective_tmt->format('d-m-Y').')')->implode(', ').'.';
        }

        return $notes;
    }
}
