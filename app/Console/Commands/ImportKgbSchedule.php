<?php

namespace App\Console\Commands;

use App\Services\KgbScheduleImportService;
use Illuminate\Console\Command;

class ImportKgbSchedule extends Command
{
    protected $signature = 'kgb:import-schedule
        {file : Path file Excel daftar jadwal KGB (kolom NIP dan KGB)}
        {--dry-run : Hanya memeriksa, tidak menyimpan}';

    protected $description = 'Impor jadwal KGB berikutnya dari daftar yang dicatat manual';

    public function handle(KgbScheduleImportService $importer): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $r = $importer->run($file, (bool) $this->option('dry-run'));
        $dry = $r['dry_run'];

        $this->line(($dry ? 'Akan dibuat' : 'Dibuat').'          : '.count($r['created']));
        $this->line('Sudah ada          : '.count($r['existing']));
        $this->line(($dry ? 'Akan diverifikasi' : 'Diberi penanda Fix').' : '.count($r['verified']));
        $this->line('Konflik            : '.count($r['conflicts']));
        $this->line('Error              : '.count($r['errors']));

        foreach ($r['warnings'] as $w) {
            $this->warn($w);
        }
        foreach ($r['conflicts'] as $c) {
            $this->warn('KONFLIK '.$c);
        }
        foreach ($r['errors'] as $e) {
            $this->error($e);
        }

        if ($dry) {
            $this->info('Dry run: tidak ada data yang disimpan.');
        } elseif ($r['errors'] || $r['conflicts']) {
            $this->warn('Baris yang valid sudah tersimpan. Perbaiki baris bermasalah di atas lalu jalankan ulang (aman diulang).');
        } else {
            $this->info('Selesai.');
        }

        return ($r['errors'] || $r['conflicts']) ? self::FAILURE : self::SUCCESS;
    }
}
