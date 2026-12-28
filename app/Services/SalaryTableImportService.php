<?php

namespace App\Services;

use App\Models\SalaryTable;
use App\Models\SalaryTableRow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Mengimpor tabel gaji format lebar: satu sheet per golongan ("Golongan I" ... "Golongan IV"),
 * MKG (tahun) di kolom A, huruf ruang (a-e) di kolom berikutnya. Tidak menebak sel kosong.
 */
class SalaryTableImportService
{
    /**
     * @return array{rows: list<array{grade: string, service_years: int, amount: string}>, counts: array<string,int>, title: ?string, regulation: ?string, warnings: list<string>, errors: list<string>}
     */
    public function parse(string $path): array
    {
        $result = ['rows' => [], 'counts' => [], 'title' => null, 'regulation' => null, 'warnings' => [], 'errors' => []];

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $e) {
            $result['errors'][] = 'File tidak bisa dibaca sebagai Excel: '.$e->getMessage();

            return $result;
        }

        $seen = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (! preg_match('/^\s*Golongan\s+(IV|III|II|I)\s*$/i', $sheet->getTitle(), $m)) {
                continue; // sheet lain (mis. "Semua Golongan") diabaikan
            }

            $roman = strtoupper($m[1]);
            $name = $sheet->getTitle();
            $data = $sheet->toArray(null, true, false, false); // nilai mentah, tanpa format angka
            $count = 0;

            if ($result['title'] === null && isset($data[0][0]) && is_string($data[0][0])) {
                $result['title'] = trim($data[0][0]);
                if (preg_match('/\(([^)]+)\)/', $result['title'], $reg)) {
                    $result['regulation'] = trim($reg[1]);
                }
            }

            $headerIdx = null;
            foreach ($data as $i => $row) {
                if ($i > 8) {
                    break;
                }
                $filled = array_filter(array_slice($row, 1), fn ($v) => $v !== null && $v !== '');
                if ($filled && collect($filled)->every(fn ($v) => is_string($v) && preg_match('/^[a-e]$/i', trim($v)))) {
                    $headerIdx = $i;
                    break;
                }
            }

            if ($headerIdx === null) {
                $result['errors'][] = "Sheet \"{$name}\": baris huruf ruang (a, b, c, ...) tidak ditemukan.";

                continue;
            }

            $letters = [];
            foreach ($data[$headerIdx] as $col => $v) {
                if ($col > 0 && $v !== null && $v !== '') {
                    $letters[$col] = strtolower(trim($v));
                }
            }

            foreach ($data as $i => $row) {
                if ($i <= $headerIdx) {
                    continue;
                }
                $line = $i + 1;
                $mkg = $row[0] ?? null;
                $cells = array_filter(array_slice($row, 1), fn ($v) => $v !== null && $v !== '');

                if ($mkg === null || $mkg === '') {
                    if ($cells) {
                        $result['errors'][] = "Sheet \"{$name}\" baris {$line}: ada nominal tetapi kolom MKG kosong.";
                    }

                    continue;
                }
                if (! is_numeric($mkg) || (float) $mkg !== floor((float) $mkg) || $mkg < 0) {
                    if ($cells) {
                        $result['errors'][] = "Sheet \"{$name}\" baris {$line}: MKG \"{$mkg}\" bukan bilangan bulat.";
                    } else {
                        $result['warnings'][] = "Sheet \"{$name}\" baris {$line}: \"{$mkg}\" dilewati (bukan baris data).";
                    }

                    continue;
                }

                $years = (int) $mkg;

                foreach ($letters as $col => $letter) {
                    $value = $row[$col] ?? null;
                    if ($value === null || $value === '') {
                        continue; // kosong = memang tidak ada di tabel
                    }

                    $cellRef = Coordinate::stringFromColumnIndex($col + 1).$line;

                    if (! is_numeric($value) || (float) $value <= 0) {
                        $result['errors'][] = "Sheet \"{$name}\" sel {$cellRef}: nilai \"{$value}\" bukan nominal yang valid.";

                        continue;
                    }

                    $grade = SalaryTableRow::normalizeGrade($roman.'/'.$letter);
                    $key = $grade.'|'.$years;

                    if (isset($seen[$key])) {
                        $result['errors'][] = "Sheet \"{$name}\" sel {$cellRef}: golongan {$grade} MKG {$years} muncul lebih dari sekali.";

                        continue;
                    }

                    $seen[$key] = true;
                    $result['rows'][] = ['grade' => $grade, 'service_years' => $years, 'amount' => number_format((float) $value, 2, '.', '')];
                    $count++;
                }
            }

            $result['counts'][$roman] = ($result['counts'][$roman] ?? 0) + $count;
        }

        if ($result['counts'] === []) {
            $result['errors'][] = 'Tidak ada sheet "Golongan I" sampai "Golongan IV" di file ini.';
        } else {
            $missing = array_values(array_diff(['I', 'II', 'III', 'IV'], array_keys($result['counts'])));
            if ($missing) {
                $result['warnings'][] = 'Sheet golongan yang tidak ditemukan: '.implode(', ', $missing).'.';
            }
        }

        return $result;
    }

    /**
     * @param  array{name: string, version: string, effective_from: string, effective_to?: ?string, regulation_reference?: ?string}  $meta
     */
    public function import(string $path, array $meta, bool $closePrevious = false): SalaryTable
    {
        $parsed = $this->parse($path);
        if ($parsed['errors']) {
            throw new \RuntimeException("File tabel gaji tidak valid:\n- ".implode("\n- ", $parsed['errors']));
        }

        $name = trim($meta['name'] ?? '');
        $version = trim($meta['version'] ?? '');
        if ($name === '' || $version === '') {
            throw new \InvalidArgumentException('Nama dan versi tabel gaji wajib diisi.');
        }

        try {
            $from = CarbonImmutable::parse($meta['effective_from'] ?? '')->startOfDay();
            $to = ! empty($meta['effective_to']) ? CarbonImmutable::parse($meta['effective_to'])->startOfDay() : null;
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Tanggal berlaku tidak valid. Gunakan format YYYY-MM-DD.');
        }
        if ($to && $to->lt($from)) {
            throw new \InvalidArgumentException('Tanggal akhir berlaku tidak boleh sebelum tanggal mulai.');
        }

        if (SalaryTable::where('name', $name)->where('version', $version)->exists()) {
            throw new \RuntimeException("Tabel \"{$name}\" versi \"{$version}\" sudah ada. Gunakan versi lain; tabel lama tidak ditimpa.");
        }

        $overlaps = SalaryTable::query()
            ->whereDate('effective_from', '<=', ($to ?? CarbonImmutable::parse('9999-12-31'))->toDateString())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $from->toDateString()))
            ->get();

        foreach ($overlaps as $other) {
            $closable = $closePrevious && $other->effective_from->lt($from);
            if (! $closable) {
                throw new \RuntimeException('Rentang tanggal tumpang tindih dengan tabel "'.$other->name.' '.$other->version
                    .'" ('.$other->effective_from->format('d-m-Y').' s.d. '.($other->effective_to?->format('d-m-Y') ?? 'sekarang').').'
                    .' Atur tanggal akhir tabel itu, atau gunakan opsi --close-previous bila tabel itu dimulai sebelum tanggal ini.');
            }
        }

        return DB::transaction(function () use ($overlaps, $from, $to, $name, $version, $meta, $parsed, $path) {
            foreach ($overlaps as $other) {
                $other->update(['effective_to' => $from->subDay()->toDateString()]);
            }

            $table = SalaryTable::create([
                'name' => $name,
                'version' => $version,
                'regulation_reference' => $meta['regulation_reference'] ?? $parsed['regulation'],
                'effective_from' => $from->toDateString(),
                'effective_to' => $to?->toDateString(),
                'source_file' => basename($path),
            ]);

            $now = now();
            foreach (array_chunk($parsed['rows'], 500) as $chunk) {
                SalaryTableRow::query()->insert(array_map(fn ($r) => $r + [
                    'salary_table_id' => $table->id, 'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }

            return $table;
        });
    }
}
