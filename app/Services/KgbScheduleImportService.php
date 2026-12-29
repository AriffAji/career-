<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\Employee;
use App\Models\KgbRecord;
use App\Models\KgbStatusHistory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Mengimpor daftar jadwal KGB berikutnya (kolom NIP dan KGB) yang dicatat manual oleh administrator.
 * Tidak menebak: baris bermasalah dilaporkan dan dilewati, tidak pernah diperbaiki otomatis.
 */
class KgbScheduleImportService
{
    public function __construct(private KgbScheduleService $schedule) {}

    /** @return array{rows: list<array<string, mixed>>, errors: list<string>, warnings: list<string>, fatal: bool} */
    public function parse(string $path): array
    {
        $out = ['rows' => [], 'errors' => [], 'warnings' => [], 'fatal' => false];

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($path)->getActiveSheet();
            $data = $sheet->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            $out['fatal'] = true;
            $out['errors'][] = 'File tidak bisa dibaca sebagai Excel: '.$e->getMessage();

            return $out;
        }

        $headerIdx = $nipCol = $kgbCol = null;
        foreach (array_slice($data, 0, 10, true) as $i => $row) {
            $n = $k = null;
            foreach ($row as $c => $v) {
                $t = is_string($v) ? trim($v) : '';
                if ($n === null && preg_match('/^nip$/i', $t)) {
                    $n = $c;
                }
                if ($k === null && preg_match('/^kgb$/i', $t)) {
                    $k = $c;
                }
            }
            if ($n !== null && $k !== null) {
                [$headerIdx, $nipCol, $kgbCol] = [$i, $n, $k];
                break;
            }
        }

        if ($headerIdx === null) {
            $out['fatal'] = true;
            $out['errors'][] = 'Kolom berjudul "NIP" dan "KGB" tidak ditemukan di 10 baris pertama.';

            return $out;
        }

        $noteCol = $fixCol = null;
        foreach ($data[$headerIdx] as $c => $v) {
            $t = is_string($v) ? trim($v) : '';
            if ($noteCol === null && $t !== '' && preg_match('/pangkat|catatan|keterangan/i', $t)) {
                $noteCol = $c;
            }
            if ($fixCol === null && preg_match('/^(fix|status|verifikasi|terverifikasi)$/i', $t)) {
                $fixCol = $c;
            }
        }
        if ($fixCol === null) { // kolom penanda tanpa judul: cari kolom yang berisi kata "Fix"
            $width = max(array_map('count', $data));
            for ($c = $kgbCol + 1; $c < $width; $c++) {
                if ($c === $noteCol) {
                    continue;
                }
                foreach (array_slice($data, $headerIdx + 1) as $row) {
                    if (strtolower(trim((string) ($row[$c] ?? ''))) === 'fix') {
                        $fixCol = $c;
                        break 2;
                    }
                }
            }
        }

        $byNip = [];
        foreach ($data as $i => $row) {
            if ($i <= $headerIdx) {
                continue;
            }
            $line = $i + 1;
            $rawNip = $row[$nipCol] ?? null;
            $rawDate = $row[$kgbCol] ?? null;
            if (($rawNip === null || $rawNip === '') && ($rawDate === null || $rawDate === '')) {
                continue; // baris kosong
            }

            // NIP harus bertipe teks di Excel. Sel numerik memotong angka (presisi hanya 15 digit).
            $nipCellType = ($rawNip === null || $rawNip === '')
                ? null
                : $sheet->getCell(Coordinate::stringFromColumnIndex($nipCol + 1).$line)->getDataType();
            $sciNotation = is_string($rawNip) && preg_match('/^[+-]?\d+(?:[.,]\d+)?\s*[eE][+-]?\d+$/', trim($rawNip)) === 1;
            if ($nipCellType === DataType::TYPE_NUMERIC || is_int($rawNip) || is_float($rawNip) || $sciNotation) {
                $out['errors'][] = "baris {$line}: NIP tersimpan sebagai angka dan bisa terpotong. Ubah kolom NIP menjadi teks.";

                continue;
            }

            $nip = preg_replace('/\D+/', '', (string) $rawNip);
            if ($nip === '') {
                $out['errors'][] = "baris {$line}: NIP kosong.";

                continue;
            }

            $label = "baris {$line} (NIP …".substr($nip, -4).')';
            $date = $this->parseDate($rawDate);
            if (! $date) {
                $out['errors'][] = "{$label}: tanggal KGB \"".(is_scalar($rawDate) ? $rawDate : '')."\" tidak terbaca (gunakan dd-mm-yyyy).";

                continue;
            }

            $note = $noteCol !== null ? trim((string) ($row[$noteCol] ?? '')) : '';
            $byNip[$nip][] = [
                'line' => $line,
                'nip' => $nip,
                'date' => $date,
                'verified' => $fixCol !== null && strtolower(trim((string) ($row[$fixCol] ?? ''))) === 'fix',
                'note' => $note !== '' ? $note : null,
            ];
        }

        foreach ($byNip as $nip => $rows) {
            if (count($rows) > 1) {
                foreach ($rows as $r) {
                    $out['errors'][] = "baris {$r['line']} (NIP …".substr((string) $nip, -4).'): NIP muncul lebih dari sekali di file. Baris dilewati.';
                }

                continue;
            }
            $out['rows'][] = $rows[0];
        }
        usort($out['rows'], fn ($a, $b) => $a['line'] <=> $b['line']);

        return $out;
    }

    /** @return array{dry_run: bool, created: list<string>, existing: list<string>, verified: list<string>, conflicts: list<string>, errors: list<string>, warnings: list<string>} */
    public function run(string $path, bool $dryRun = false): array
    {
        $parsed = $this->parse($path);
        $out = [
            'dry_run' => $dryRun, 'created' => [], 'existing' => [], 'verified' => [],
            'conflicts' => [], 'errors' => $parsed['errors'], 'warnings' => $parsed['warnings'],
        ];

        if ($parsed['fatal']) {
            return $out;
        }

        $plans = array_map(fn ($row) => $this->plan($row), $parsed['rows']);

        $apply = function () use (&$out, $plans, $dryRun) {
            foreach ($plans as $p) {
                switch ($p['action']) {
                    case 'error':
                        $out['errors'][] = $p['message'];
                        break;
                    case 'conflict':
                        $out['conflicts'][] = $p['message'];
                        break;
                    case 'exists':
                        $out['existing'][] = $p['label'];
                        if ($p['verify']) {
                            if (! $dryRun) {
                                $p['record']->forceFill(['verified_at' => now()])->save();
                            }
                            $out['verified'][] = $p['label'];
                        }
                        break;
                    case 'create':
                        if (! $dryRun) {
                            $this->create($p['employee'], $p['row']);
                        }
                        $out['created'][] = $p['label'].' → '.$p['row']['date']->format('d-m-Y');
                        break;
                }
            }
        };

        $dryRun ? $apply() : DB::transaction($apply);

        return $out;
    }

    private function plan(array $row): array
    {
        $single = ($row['line'] ?? 0) === 0; // form satu pegawai: pesan tanpa awalan "baris"
        $label = $single ? 'Jadwal' : "baris {$row['line']} (NIP …".substr($row['nip'], -4).')';
        $fail = fn (string $action, string $message) => ['action' => $action, 'label' => $label, 'message' => $single ? $message : "{$label}: {$message}"];

        $employee = Employee::where('nip', $row['nip'])->first();
        if (! $employee) {
            return $fail('error', 'NIP tidak ditemukan di data pegawai.');
        }
        if ($employee->employment_type === 'PPPK') {
            return $fail('error', 'PPPK tidak dihitung otomatis (aturan KGB PPPK belum dikonfirmasi).');
        }
        if ($employee->pns_tmt && $row['date']->lte(CarbonImmutable::instance($employee->pns_tmt))) {
            return $fail('error', 'tanggal KGB tidak setelah TMT PNS ('.$employee->pns_tmt->format('d-m-Y').').');
        }

        $records = KgbRecord::where('employee_id', $employee->id)
            ->where('status', '!=', KgbStatus::Dibatalkan->value)
            ->orderBy('planned_tmt')->orderBy('id')->get();

        $same = $records->first(fn ($r) => $r->planned_tmt->toDateString() === $row['date']->toDateString());
        if ($same) {
            return ['action' => 'exists', 'label' => $label, 'record' => $same, 'verify' => $row['verified'] && ! $same->verified_at];
        }

        $last = $records->last();
        if ($last) {
            if ($last->status !== KgbStatus::Selesai) {
                return $fail('conflict', 'sudah ada catatan KGB berstatus "'.$last->status->label().'" pada '
                    .$last->planned_tmt->format('d-m-Y').'. Tidak ditambah agar tidak ganda; periksa catatan itu.');
            }
            $lastDate = $last->effective_tmt ?? $last->planned_tmt;
            if ($row['date']->lte(CarbonImmutable::instance($lastDate))) {
                return $fail('conflict', 'tanggal tidak setelah KGB terakhir yang tercatat ('.$lastDate->format('d-m-Y').').');
            }
        }

        return ['action' => 'create', 'label' => $label, 'row' => $row, 'employee' => $employee];
    }

    private function create(Employee $employee, array $row): KgbRecord
    {
        $record = new KgbRecord([
            'employee_id' => $employee->id,
            'basis_type' => 'manual',
            'cycle_years' => $this->schedule->cycleYears(),
            'planned_tmt' => $row['date']->toDateString(),
            'status' => KgbStatus::Upcoming->value,
            'notes' => $row['note'] ? 'Catatan: '.$row['note'] : null,
        ]);
        $record->forceFill(['verified_at' => $row['verified'] ? now() : null])->save();

        KgbStatusHistory::create([
            'kgb_record_id' => $record->id,
            'from_status' => null,
            'to_status' => KgbStatus::Upcoming->value,
            'note' => 'Jadwal dicatat manual dari daftar impor.',
            'changed_at' => now(),
        ]);

        return $record;
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (is_int($value) || is_float($value)) {
            return ($value > 20000 && $value < 80000)
                ? CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay()
                : null;
        }

        $s = trim((string) $value);

        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $s, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }

        return null;
    }

        /**
     * Mencatat satu jadwal KGB berikutnya (form per pegawai). Aturannya sama dengan impor.
     *
     * @return array{ok: bool, message: string}
     */
    public function recordOne(Employee $employee, CarbonImmutable $date, ?string $note = null, bool $verified = false): array
    {
        $plan = $this->plan([
            'line' => 0, 'nip' => $employee->nip, 'date' => $date->startOfDay(),
            'verified' => $verified, 'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);

        switch ($plan['action']) {
            case 'create':
                DB::transaction(fn () => $this->create($employee, $plan['row']));

                return ['ok' => true, 'message' => 'Jadwal KGB '.$date->format('d-m-Y').' dicatat sebagai jadwal manual.'];

            case 'exists':
                if ($plan['verify']) {
                    $plan['record']->forceFill(['verified_at' => now()])->save();

                    return ['ok' => true, 'message' => 'Jadwal itu sudah tercatat; kini ditandai terverifikasi.'];
                }

                return ['ok' => true, 'message' => 'Jadwal dengan tanggal itu sudah tercatat.'];

            default:
                return ['ok' => false, 'message' => $plan['message']];
        }
    }
}
