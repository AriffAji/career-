<?php

namespace App\Console\Commands;

use App\Services\DocumentGenerationService;
use App\Services\KgbPlaceholderService;
use Illuminate\Console\Command;

class AddDocumentTemplate extends Command
{
    protected $signature = 'kgb:template-add
        {file : Path file Word (.docx) yang berisi penanda seperti ${nama_pegawai}}
        {--name= : Nama template (bawaan: Draft SK KGB)}';

    protected $description = 'Mendaftarkan template Word untuk draft SK KGB';

    public function handle(DocumentGenerationService $docs): int
    {
        try {
            $template = $docs->registerTemplate($this->argument('file'), $this->option('name') ?: 'Draft SK KGB');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $variables = $template->placeholders ?? [];
        $known = array_keys(KgbPlaceholderService::CATALOG);

        $this->info('Template tersimpan: '.$template->label().'. Versi sebelumnya dinonaktifkan (tidak dihapus).');
        $this->line('Penanda dikenali      : '.(implode(', ', array_intersect($variables, $known)) ?: '-'));

        $unknown = array_diff($variables, $known);
        if ($unknown) {
            $this->warn('Penanda TIDAK dikenal  : '.implode(', ', $unknown).' (akan dibiarkan apa adanya di dokumen)');
        }
        if (! $variables) {
            $this->warn('Tidak ada penanda ditemukan. Tulis penanda dengan format ${nama_pegawai} di dokumen Word.');
        }

        return self::SUCCESS;
    }
}
