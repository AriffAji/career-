<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ExcelValue
{
    private const DATE_FORMATS = ['d-m-Y', 'd/m/Y', 'j-n-Y', 'j/n/Y', 'Y-m-d', 'Y/m/d'];

    /** Mengembalikan Y-m-d, atau null jika tidak terbaca. */
    public static function parseDate(mixed $raw): ?string
    {
        if ($raw instanceof DateTimeInterface) {
            return $raw->format('Y-m-d');
        }
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_numeric($raw)) {
            $serial = (float) $raw;
            // Rentang serial Excel yang masuk akal (sekitar tahun 1927 s.d. 2119).
            return ($serial >= 10000 && $serial <= 80000)
                ? Date::excelToDateTimeObject($serial)->format('Y-m-d')
                : null;
        }

        $text = trim((string) $raw);
        foreach (self::DATE_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $text);
            if ($date && $date->format($format) === $text) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** Membersihkan NIP: buang spasi, apostrof, dan ubah angka Excel menjadi teks. */
    public static function normalizeNip(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }
        if (is_float($raw) || is_int($raw)) {
            return sprintf('%.0f', $raw);
        }

        return preg_replace('/[\s\']+/', '', (string) $raw);
    }

    public static function isValidNip(string $nip): bool
    {
        return (bool) preg_match('/^\d{18}$/', $nip);
    }

    public static function text(mixed $raw): string
    {
        return trim((string) ($raw ?? ''));
    }
}
