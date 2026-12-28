<?php

namespace App\Console\Commands;

use App\Services\SalaryTableImportService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class ImportSalaryTable extends Command
{
    protected $signature = 'salary:import
        {file : Path file Excel tabel gaji}
        {--from= : Tanggal mulai berlaku (YYYY-MM-DD), wajib}
        {--to= : Tanggal akhir berlaku (YYYY-MM-DD), kosongkan bila masih berlaku}
        {--table-name= : Nama tabel (bawaan: Tabel Gaji PNS)}
        {--table-version= : Versi tabel, mis. "PP 5/2024"}
        {--close-previous : Tutup versi sebelumnya sehari sebelum tanggal mulai}
        {--dry-run : Hanya memeriksa file, tidak menyimpan}';

    protected $description = 'Impor tabel gaji pokok dari Excel (format satu sheet per golongan)';

    public function handle(SalaryTableImportService $importer): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $parsed = $importer->parse($file);

        $this->line('Judul sheet     : '.($parsed['title'] ?? '-'));
        $this->line('Dasar peraturan : '.($parsed['regulation'] ?? '-'));
        foreach ($parsed['counts'] as $roman => $count) {
            $this->line("Golongan {$roman}".str_repeat(' ', 6 - strlen($roman)).": {$count} nominal");
        }
        $this->line('Total           : '.count($parsed['rows']).' nominal');

        foreach ($parsed['warnings'] as $warning) {
            $this->warn($warning);
        }
        if ($parsed['errors']) {
            foreach ($parsed['errors'] as $error) {
                $this->error($error);
            }
            $this->error('File tidak diimpor karena ada kesalahan di atas.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run: file valid, tidak ada data yang disimpan.');

            return self::SUCCESS;
        }

        $from = $this->option('from');
        if (! $from) {
            $this->error('Opsi --from (tanggal mulai berlaku) wajib diisi. Tanggal ini tidak ada di file dan tidak ditebak.');

            return self::FAILURE;
        }
        if (! $this->option('table-version')) {
            $this->error('Opsi --table-version wajib diisi, mis. --table-version="PP 5/2024".');

            return self::FAILURE;
        }

        try {
            CarbonImmutable::parse($from);
            $table = $importer->import($file, [
                'name' => $this->option('table-name') ?: 'Tabel Gaji PNS',
                'version' => $this->option('table-version'),
                'effective_from' => $from,
                'effective_to' => $this->option('to'),
            ], (bool) $this->option('close-previous'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Tabel gaji tersimpan: '.$table->name.' '.$table->version.' (berlaku mulai '.$table->effective_from->format('d-m-Y').').');

        return self::SUCCESS;
    }
}
