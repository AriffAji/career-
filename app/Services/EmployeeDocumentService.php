<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EmployeeDocumentService
{
    private const DISK = 'local'; // privat, tidak punya URL publik

    public function store(Employee $employee, array $data, UploadedFile $file): EmployeeDocument
    {
        // Nama file di disk diacak; nama asli hanya disimpan di database untuk tampilan.
        $path = $file->store("employee-documents/{$employee->id}", self::DISK);

        try {
            return $employee->documents()->create([
                'category' => $data['category'],
                'title' => $data['title'],
                'document_number' => $data['document_number'] ?? null,
                'document_date' => $data['document_date'] ?? null,
                'description' => $data['description'] ?? null,
                'original_name' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }
    }

    /** Dokumen baru menggantikan yang lama. Baris dan file lama tetap disimpan sebagai riwayat. */
    public function replace(EmployeeDocument $old, array $data, UploadedFile $file): EmployeeDocument
    {
        return DB::transaction(function () use ($old, $data, $file) {
            $new = $this->store($old->employee, [
                'category' => $old->category,
                'title' => $old->title,
                'document_number' => $data['document_number'] ?? $old->document_number,
                'document_date' => $data['document_date'] ?? $old->document_date?->toDateString(),
                'description' => $data['description'] ?? $old->description,
            ], $file);

            $old->update(['replaced_by_id' => $new->id, 'replaced_at' => now()]);

            return $new;
        });
    }
}
