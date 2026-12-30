<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\KgbRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Daftar penanda (placeholder) yang bisa dipakai di template Word, dan nilainya dari database.
 * Kelas ini tidak berisi kalimat resmi; susunan dokumen sepenuhnya ada di template milik administrator.
 */
class KgbPlaceholderService
{
    /** @var array<string, string> penanda => keterangan */
    public const CATALOG = [
        'nama_pegawai' => 'Nama lengkap pegawai',
        'nip' => 'NIP',
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir (dd-mm-yyyy)',
        'tanggal_lahir_panjang' => 'Tanggal lahir (contoh: 1 Maret 1990)',
        'pangkat' => 'Pangkat yang berlaku pada TMT KGB',
        'golongan' => 'Golongan ruang yang berlaku pada TMT KGB',
        'jabatan' => 'Jabatan',
        'jenjang_jabatan' => 'Jenjang jabatan',
        'unit_kerja' => 'Unit kerja',
        'jurusan' => 'Jurusan / penempatan',
        'tmt_cpns' => 'TMT CPNS (dd-mm-yyyy)',
        'tmt_pns' => 'TMT PNS (dd-mm-yyyy)',
        'tmt_kgb' => 'TMT KGB (efektif bila ada, jika tidak jadwal rencana)',
        'tmt_kgb_panjang' => 'TMT KGB (contoh: 1 Maret 2027)',
        'tmt_kgb_lama' => 'TMT KGB sebelumnya',
        'tmt_kgb_berikutnya' => 'TMT KGB berikutnya (TMT KGB + siklus tersimpan)',
        'masa_kerja_tahun' => 'Masa kerja golongan (tahun), dari snapshot KGB',
        'masa_kerja_bulan' => 'Masa kerja golongan (bulan), dari snapshot KGB',
        'gaji_lama' => 'Gaji pokok lama (angka berpemisah ribuan, tanpa "Rp")',
        'gaji_baru' => 'Gaji pokok baru (angka berpemisah ribuan, tanpa "Rp")',
        'nomor_sk' => 'Nomor SK',
        'tanggal_sk' => 'Tanggal SK (dd-mm-yyyy)',
        'tanggal_sk_panjang' => 'Tanggal SK (contoh: 1 Maret 2027)',
        'tanggal_cetak' => 'Tanggal pembuatan draft (dd-mm-yyyy)',
        'tanggal_cetak_panjang' => 'Tanggal pembuatan draft (contoh: 1 Maret 2027)',
    ];

    private const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public function __construct(private KgbRankResolver $ranks) {}

    /** @return array{values: array<string, ?string>, labels: array<string, string>, warnings: list<string>} */
    public function resolve(KgbRecord $record, ?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $employee = $record->employee()->with(['department', 'organizationalUnit'])->first();
        $tmt = CarbonImmutable::instance($record->effective_tmt ?? $record->planned_tmt)->startOfDay();
        $previous = $record->previousRecord;
        $previousTmt = $previous ? ($previous->effective_tmt ?? $previous->planned_tmt) : null;

        $rank = $this->ranks->resolve($employee, $tmt);
        if ($record->status === KgbStatus::Selesai && $record->grade_used) {
            $rankName = $record->rank_name_used;
            $grade = $record->grade_used;
        } else {
            $rankName = $rank->rankName ?? $record->rank_name_used;
            $grade = $rank->grade ?? $record->grade_used;
        }

        $values = [
            'nama_pegawai' => $employee->full_name,
            'nip' => $employee->nip,
            'tempat_lahir' => $employee->birth_place,
            'tanggal_lahir' => $this->short($employee->birth_date),
            'tanggal_lahir_panjang' => $this->long($employee->birth_date),
            'pangkat' => $rankName,
            'golongan' => $grade,
            'jabatan' => $employee->position_name,
            'jenjang_jabatan' => $employee->position_level,
            'unit_kerja' => $employee->organizationalUnit?->name,
            'jurusan' => $employee->department?->name,
            'tmt_cpns' => $this->short($employee->cpns_tmt),
            'tmt_pns' => $this->short($employee->pns_tmt),
            'tmt_kgb' => $this->short($tmt),
            'tmt_kgb_panjang' => $this->long($tmt),
            'tmt_kgb_lama' => $this->short($previousTmt),
            'tmt_kgb_berikutnya' => $this->short($tmt->addYearsNoOverflow((int) $record->cycle_years)),
            'masa_kerja_tahun' => $record->service_years_used !== null ? (string) $record->service_years_used : null,
            'masa_kerja_bulan' => $record->service_months_used !== null ? (string) $record->service_months_used : null,
            'gaji_lama' => $this->money($record->old_salary),
            'gaji_baru' => $this->money($record->new_salary),
            'nomor_sk' => $record->sk_number,
            'tanggal_sk' => $this->short($record->sk_date),
            'tanggal_sk_panjang' => $this->long($record->sk_date),
            'tanggal_cetak' => $this->short($today),
            'tanggal_cetak_panjang' => $this->long($today),
        ];

        $warnings = $rank->notes();
        if (! $record->verified_at) {
            $warnings[] = 'Jadwal KGB ini belum ditandai terverifikasi.';
        }
        if ($values['gaji_baru'] === null) {
            $warnings[] = 'Nominal gaji belum tersedia (menunggu aturan masa kerja golongan dan snapshot gaji).';
        }

        return ['values' => array_map(fn ($v) => $v === null ? null : trim((string) $v), $values), 'labels' => self::CATALOG, 'warnings' => $warnings];
    }

    private function short(?CarbonInterface $date): ?string
    {
        return $date?->format('d-m-Y');
    }

    private function long(?CarbonInterface $date): ?string
    {
        return $date ? $date->day.' '.self::MONTHS[$date->month].' '.$date->year : null;
    }

    private function money(mixed $value): ?string
    {
        return $value === null ? null : number_format((float) $value, 0, ',', '.');
    }
}
