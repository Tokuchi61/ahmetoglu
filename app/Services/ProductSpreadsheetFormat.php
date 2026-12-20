<?php

namespace App\Services;

use App\Models\ProductTransfer;
use DomainException;
use ZipArchive;

final class ProductSpreadsheetFormat
{
    public const MARKER = 'AHMETOGLU-PRODUCTS';

    public const VERSION = '2';

    public const CHUNK_SIZE = 32760;

    public const ENCODED = '[AHMETOGLU-ENCODED]';

    public const NULLS = '__nulls';

    public const ENCODING = '__encoded';

    public static function validateFile(string $path, string $format): void
    {
        if (! is_file($path) || filesize($path) > ProductTransfer::MAX_FILE_KILOBYTES * 1024) {
            throw new DomainException('Ürün dosyası bulunamadı veya 10 MB sınırını aşıyor. Daha az ürün seçin.');
        }
        if ($format !== 'xlsx') {
            return;
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Geçerli bir XLSX dosyası seçin.');
        }
        try {
            $bytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if ($entry === false) {
                    throw new DomainException('Excel arşivi okunamadı.');
                }
                $bytes += $entry['size'];
                if ($bytes > 100 * 1024 * 1024) {
                    throw new DomainException('Excel dosyasının açılmış boyutu 100 MB sınırını aşıyor.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    /** @param list<mixed> $values
     * @return array<string, mixed> */
    public static function record(array $values): array
    {
        return array_combine(ProductSpreadsheetExport::HEADINGS, $values);
    }

    public static function needsEncoding(string $value): bool
    {
        return strlen(mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')) > 65534
            || str_contains($value, "\r")
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', $value) === 1;
    }

    /** @param array<string, mixed> $record
     * @return array<string, mixed> */
    public static function encode(array $record, bool $xlsx): array
    {
        $nulls = array_keys(array_filter($record, fn (mixed $value): bool => $value === null));
        $encoded = [];
        foreach ($record as $field => $value) {
            if (! is_string($value)) {
                continue;
            }
            if (! mb_check_encoding($value, 'UTF-8')) {
                throw new DomainException('Ürün dosyasında geçersiz UTF-8 metin var.');
            }
            if ($xlsx && ($value === self::ENCODED || self::needsEncoding($value))) {
                $parts = str_split(base64_encode($value), self::CHUNK_SIZE);
                $encoded[$field] = ['parts' => count($parts), 'bytes' => strlen($value), 'sha256' => hash('sha256', $value)];
                $record[$field] = self::ENCODED;
                foreach ($parts as $index => $part) {
                    $record[self::chunkColumn($field, $index + 1)] = $part;
                }
            }
        }
        $record[self::NULLS] = json_encode($nulls, JSON_THROW_ON_ERROR);
        if ($xlsx) {
            $record[self::ENCODING] = json_encode($encoded, JSON_THROW_ON_ERROR);
        }

        return $record;
    }

    public static function chunkColumn(string $field, int $part): string
    {
        return '__chunk_'.$field.'_'.str_pad((string) $part, 4, '0', STR_PAD_LEFT);
    }

    /** @param array<string, string|null> $record
     * @return array<string, string|null> */
    public static function decode(array $record, bool $xlsx): array
    {
        try {
            $nulls = json_decode($record[self::NULLS] ?? '', true, 32, JSON_THROW_ON_ERROR);
            $encoded = $xlsx ? json_decode($record[self::ENCODING] ?? '', true, 32, JSON_THROW_ON_ERROR) : [];
        } catch (\JsonException) {
            throw new DomainException('Dosyanın null veya parça bilgisi geçersiz.');
        }
        if (! is_array($nulls) || ! array_is_list($nulls) || ! is_array($encoded)) {
            throw new DomainException('Dosyanın null veya parça bilgisi geçersiz.');
        }
        foreach ($nulls as $field) {
            if (! is_string($field) || ! in_array($field, ProductSpreadsheetExport::HEADINGS, true)
                || ! array_key_exists($field, $record) || isset($encoded[$field])) {
                throw new DomainException('Dosyanın null alanları içerikle çelişiyor.');
            }
            if (($record[$field] ?? '') === '') {
                $record[$field] = null;
            }
        }
        $used = [];
        foreach ($encoded as $field => $details) {
            if (! in_array($field, ProductSpreadsheetExport::HEADINGS, true) || ! is_array($details)
                || ($record[$field] ?? null) !== self::ENCODED || ! is_int($details['parts'] ?? null)
                || $details['parts'] < 1 || $details['parts'] > 16350
                || ! is_int($details['bytes'] ?? null) || $details['bytes'] < 0 || $details['bytes'] > 100 * 1024 * 1024
                || ! is_string($details['sha256'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/D', $details['sha256'])) {
                throw new DomainException('Parçalı alanın tanımı geçersiz.');
            }
            $encodedLength = (int) (4 * ceil($details['bytes'] / 3));
            if ($details['parts'] !== (int) ceil($encodedLength / self::CHUNK_SIZE)) {
                throw new DomainException('Parçalı alanın sayısı uzunluk bilgisiyle uyuşmuyor.');
            }
            $memoryLimit = ini_parse_quantity((string) ini_get('memory_limit'));
            if ($memoryLimit > 0 && memory_get_usage(true) + 5 * $details['bytes'] + 16 * 1024 * 1024 > $memoryLimit) {
                throw new DomainException('Parçalı alan işleyicinin bellek bütçesini aşıyor. CSV veya daha küçük bir dosya kullanın.');
            }
            $text = '';
            for ($part = 1; $part <= $details['parts']; $part++) {
                $column = self::chunkColumn($field, $part);
                $chunk = $record[$column] ?? null;
                if (! is_string($chunk) || $chunk === '' || strlen($chunk) > self::CHUNK_SIZE
                    || ($part < $details['parts'] && strlen($chunk) !== self::CHUNK_SIZE)
                    || preg_match('/^[A-Za-z0-9+\/=]+$/D', $chunk) !== 1) {
                    throw new DomainException('Parçalı alan eksik veya sırası/uzunluğu bozuk.');
                }
                $text .= $chunk;
                if (strlen($text) > $encodedLength) {
                    throw new DomainException('Parçalı alan beklenen uzunluğu aşıyor.');
                }
                $used[$column] = true;
            }
            $value = base64_decode($text, true);
            if ($value === false || base64_encode($value) !== $text || strlen($value) !== $details['bytes']
                || hash('sha256', $value) !== $details['sha256'] || ! mb_check_encoding($value, 'UTF-8')) {
                throw new DomainException('Parçalı alanın kodlaması, sırası veya bütünlük özeti uyuşmuyor.');
            }
            $record[$field] = $value;
        }
        foreach ($record as $column => $value) {
            if ($xlsx && in_array($column, ProductSpreadsheetExport::HEADINGS, true) && $value === self::ENCODED && ! array_key_exists($column, $encoded)) {
                throw new DomainException('Parçalı alanın bilgisi eksik.');
            }
            if (str_starts_with($column, '__chunk_') && filled($value) && ! isset($used[$column])) {
                throw new DomainException('Dosyada tanımsız ek parça var.');
            }
        }

        return array_intersect_key($record, array_flip(ProductSpreadsheetExport::HEADINGS));
    }
}
