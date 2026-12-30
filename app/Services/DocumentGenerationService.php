<?php

namespace App\Services;

use App\Enums\KgbStatus;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\KgbRecord;
use App\Models\KgbStatusHistory;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;

class DocumentGenerationService
{
    private const DISK = 'local'; // privat

    /** Status awal yang naik menjadi "Draft dibuat". Status yang sudah lebih jauh tidak diundurkan. */
    private const EARLY = [KgbStatus::Upcoming, KgbStatus::PerluPersiapan, KgbStatus::MenungguDokumen, KgbStatus::SiapDiproses];

    public function __construct(
        private KgbPlaceholderService $placeholders,
        private KgbRankResolver $ranks,
    ) {}

    /** Mendaftarkan template baru. Versi lama tetap tersimpan, hanya dinonaktifkan. */
    public function registerTemplate(string $path, string $name): DocumentTemplate
    {
        if (! is_file($path)) {
            throw new \InvalidArgumentException("File tidak ditemukan: {$path}");
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'docx') {
            throw new \InvalidArgumentException('Template harus berformat .docx.');
        }

        try {
            $variables = (new TemplateProcessor($path))->getVariables();
        } catch (\Throwable) {
            throw new \InvalidArgumentException('File bukan dokumen Word (.docx) yang valid.');
        }

        $stored = Storage::disk(self::DISK)->putFileAs('document-templates', new File($path), Str::random(40).'.docx');

        try {
            return DB::transaction(function () use ($name, $path, $stored, $variables) {
                $version = (int) DocumentTemplate::where('name', $name)->max('version') + 1;
                DocumentTemplate::where('name', $name)->update(['is_active' => false]);

                return DocumentTemplate::create([
                    'name' => $name,
                    'type' => 'kgb',
                    'version' => $version,
                    'original_name' => basename($path),
                    'stored_path' => $stored,
                    'is_active' => true,
                    'placeholders' => array_values($variables),
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);
            throw $e;
        }
    }

    /** @return list<string> */
    public function templateVariables(DocumentTemplate $template): array
    {
        $path = Storage::disk(self::DISK)->path($template->stored_path);
        if (! is_file($path)) {
            throw new \RuntimeException('File template tidak ditemukan di penyimpanan.');
        }

        return array_values((new TemplateProcessor($path))->getVariables());
    }

    /**
     * @return array{values: array<string, ?string>, labels: array<string, string>, used: list<string>, unknown: list<string>, missing: list<string>, warnings: list<string>}
     */
    public function preview(KgbRecord $record, DocumentTemplate $template): array
    {
        $data = $this->placeholders->resolve($record);
        $variables = $this->templateVariables($template);
        $known = array_keys($data['values']);

        $used = array_values(array_intersect($variables, $known));
        $missing = array_values(array_filter($used, fn ($k) => ($data['values'][$k] ?? '') === ''));

        return [
            'values' => $data['values'],
            'labels' => $data['labels'],
            'used' => $used,
            'unknown' => array_values(array_diff($variables, $known)),
            'missing' => $missing,
            'warnings' => $data['warnings'],
        ];
    }

    public function generate(KgbRecord $record, DocumentTemplate $template): GeneratedDocument
    {
        if (! $template->is_active) {
            throw ValidationException::withMessages(['template_id' => 'Template ini sudah tidak aktif. Pilih versi terbaru.']);
        }
        if ($record->status === KgbStatus::Dibatalkan) {
            throw ValidationException::withMessages(['template_id' => 'KGB yang dibatalkan tidak dibuatkan draft.']);
        }

        $preview = $this->preview($record, $template);

        Settings::setOutputEscapingEnabled(true); // karakter seperti & dan < di nama tidak merusak dokumen

        $processor = new TemplateProcessor(Storage::disk(self::DISK)->path($template->stored_path));
        foreach ($preview['used'] as $key) {
            $processor->setValue($key, (string) ($preview['values'][$key] ?? ''));
        }
        // Penanda yang tidak dikenal sengaja dibiarkan apa adanya supaya terlihat di dokumen.

        $tmp = tempnam(sys_get_temp_dir(), 'kgbdraft');
        $processor->saveAs($tmp);

        $stored = Storage::disk(self::DISK)->putFileAs(
            'kgb-drafts/'.$record->employee_id, new File($tmp), Str::random(40).'.docx'
        );
        $size = (int) filesize($tmp);
        @unlink($tmp);

        try {
            return DB::transaction(function () use ($record, $template, $preview, $stored, $size) {
                $generated = GeneratedDocument::create([
                    'employee_id' => $record->employee_id,
                    'kgb_record_id' => $record->id,
                    'document_template_id' => $template->id,
                    'stored_path' => $stored,
                    'size' => $size,
                    'values' => array_intersect_key($preview['values'], array_flip($preview['used'])),
                    'missing' => $preview['missing'],
                    'generated_at' => now(),
                ]);

                $this->ranks->applySnapshot($record); // menyimpan pangkat/golongan yang dipakai

                if (in_array($record->status, self::EARLY, true)) {
                    $from = $record->status;
                    $record->update(['status' => KgbStatus::DraftDibuat->value]);
                    KgbStatusHistory::create([
                        'kgb_record_id' => $record->id,
                        'from_status' => $from->value,
                        'to_status' => KgbStatus::DraftDibuat->value,
                        'note' => 'Draft dibuat dari template "'.$template->label().'".',
                        'changed_at' => now(),
                    ]);
                }

                return $generated;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);
            throw $e;
        }
    }
}
