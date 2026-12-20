<?php

namespace App\Services;

use App\Models\ProductTransfer;
use DomainException;
use Generator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use ZipArchive;

final class CatalogSpreadsheet
{
    private const MARKER = 'AHMETOGLU-CATALOG';

    private const PRIVATE_COLUMNS = ['__table', '__key', '__fields'];

    private const TABLE_FILENAMES = ['categories' => 'kategoriler', 'products' => 'products', 'media' => 'medya', 'settings' => 'ayarlar'];

    public function __construct(private CatalogPackageService $packages) {}

    public function recognizes(string $path, string $format): bool
    {
        try {
            ProductSpreadsheetFormat::validateFile($path, $format);
            foreach ($this->readRows($path, $format, firstOnly: true) as $row) {
                return ($row[0] ?? null) === self::MARKER;
            }
        } catch (\Exception) {
            return false;
        }

        return false;
    }

    /** @return list<array{filename: string, rows: int, bytes: int, sha256: string}> */
    public function export(string $path, string $format, array $scopes): array
    {
        $manifest = $this->packages->exportTables($scopes);
        $stamp = preg_match('/^(?:katalog|products)_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-\d{6})\./D', basename($path), $matches)
            ? $matches[1] : now('Europe/Istanbul')->format('Y-m-d_H-i-s-u');
        $formats = $format === 'zip' ? ['xlsx', 'csv'] : [$format];
        $temporary = [];
        $parts = [];
        $zipPath = $path.'.'.Str::uuid();
        $zip = null;
        try {
            if ($format === 'zip') {
                $zip = new ZipArchive;
                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                    $zip = null;
                    throw new DomainException('Aktarım ZIP dosyası oluşturulamadı.');
                }
            }
            foreach ($this->partition($manifest) as $table => $chunks) {
                foreach ($chunks as $index => $data) {
                    $part = count($chunks) > 1 ? sprintf('_%03d', $index + 1) : '';
                    $stem = self::TABLE_FILENAMES[$table].'_'.$stamp.$part;
                    $rows = array_sum(array_map(fn (string $scope): int => count($data[$scope]), $data['scopes']));
                    foreach ($formats as $partFormat) {
                        $filename = $stem.'.'.$partFormat;
                        $file = $zipPath.'.'.$filename;
                        $temporary[$filename] = $file;
                        $this->write($file, $partFormat, $data);
                        if ($zip && ! $zip->addFile($file, $filename)) {
                            throw new DomainException('Tablo dosyası ZIP içine yazılamadı · '.$filename);
                        }
                        $parts[] = [
                            'filename' => $filename,
                            'rows' => $rows,
                            'bytes' => filesize($file),
                            'sha256' => hash_file('sha256', $file),
                        ];
                    }
                }
            }
            if ($zip) {
                $closed = $zip->close();
                $zip = null;
                if (! $closed || ! rename($zipPath, $path)) {
                    throw new DomainException('Aktarım ZIP dosyası yayımlanamadı.');
                }
            } else {
                foreach ($temporary as $filename => $file) {
                    if (! rename($file, dirname($path).DIRECTORY_SEPARATOR.$filename)) {
                        throw new DomainException('Aktarım dosyası yayımlanamadı · '.$filename);
                    }
                }
            }
        } finally {
            $zip?->close();
            File::delete([$zipPath, ...array_values($temporary)]);
        }

        return $parts;
    }

    private function partition(array $manifest): Generator
    {
        $combined = in_array('products', $manifest['scopes'], true) && in_array('media', $manifest['scopes'], true);
        if ($combined) {
            $productMedia = [];
            foreach ($manifest['media'] as $uuid => $media) {
                if ($media['owner_type'] === 'product') {
                    $productMedia[$media['owner']][$uuid] = $media;
                    unset($manifest['media'][$uuid]);
                }
            }
        }
        foreach (array_intersect(array_keys(self::TABLE_FILENAMES), $manifest['scopes']) as $table) {
            if ($combined && $table === 'products') {
                yield $table => $this->partitionProducts($manifest['products'], $productMedia);

                continue;
            }
            if ($combined && $table === 'media' && $manifest['media'] === []) {
                continue;
            }
            $records = $table === 'categories' ? $this->orderCategories($manifest[$table]) : $manifest[$table];
            $chunks = array_chunk($records, ProductTransfer::EXPORT_PART_ROWS, true) ?: [[]];
            yield $table => array_map(fn (array $rows): array => ['scopes' => [$table], $table => $rows], $chunks);
        }
    }

    private function partitionProducts(array $products, array $media): array
    {
        $parts = [];
        $empty = ['scopes' => ['products', 'media'], 'products' => [], 'media' => []];
        $part = $empty;
        $rows = 0;
        foreach ($products as $uuid => $product) {
            foreach (array_chunk($media[$uuid] ?? [], ProductTransfer::EXPORT_PART_ROWS - 1, true) ?: [[]] as $images) {
                $size = count($images) + 1;
                if ($rows + $size > ProductTransfer::EXPORT_PART_ROWS) {
                    $parts[] = $part;
                    $part = $empty;
                    $rows = 0;
                }
                $part['products'][$uuid] = $product;
                $part['media'] += $images;
                $rows += $size;
            }
        }
        if ($rows > 0 || $parts === []) {
            $parts[] = $part;
        }

        return $parts;
    }

    private function orderCategories(array $records): array
    {
        $children = [];
        foreach ($records as $slug => $record) {
            $children[$record['parent_slug'] ?? ''][] = $slug;
        }
        $ordered = [];
        $pending = $children[''] ?? [];
        for ($index = 0; $index < count($pending); $index++) {
            $slug = $pending[$index];
            $ordered[$slug] = $records[$slug];
            foreach ($children[$slug] ?? [] as $child) {
                $pending[] = $child;
            }
        }
        if (count($ordered) !== count($records)) {
            throw new DomainException('Kategori ağacının üst kategori ilişkileri geçersiz.');
        }

        return $ordered;
    }

    public function import(string $path, string $format, bool $withProductMedia = true, array $scopes = []): void
    {
        ProductSpreadsheetFormat::validateFile($path, $format);
        $manifest = [
            'version' => 1, 'categories' => [], 'products' => [], 'media' => [], 'settings' => [],
            'files' => [], 'settings_files' => [],
        ];
        $headings = [];
        $tables = [];
        foreach ($this->readRows($path, $format) as $index => $values) {
            if ($index === 1) {
                if (($values[0] ?? null) !== self::MARKER || ($values[1] ?? null) !== '1' || ($values[2] ?? null) !== $format) {
                    throw new DomainException('Katalog tablosunun biçimi geçersiz.');
                }
                $tables = json_decode($values[3] ?? '', true, 16, JSON_THROW_ON_ERROR);
                if (! is_array($tables) || $tables === []) {
                    throw new DomainException('Aktarılacak tablolar bulunamadı.');
                }
                $tables = $this->packages->scopes($tables);

                continue;
            }
            if ($index === 2) {
                $headings = $values;
                if (array_slice($headings, 0, 3) !== self::PRIVATE_COLUMNS || count(array_unique($headings)) !== count($headings)) {
                    throw new DomainException('Katalog tablosunun sütun başlıkları geçersiz.');
                }

                continue;
            }
            if ($index > 100002 || count($values) > count($headings)) {
                throw new DomainException('Katalog satır sınırı veya sütun yapısı geçersiz.');
            }
            if (! array_filter($values, fn ($value): bool => $value !== null && $value !== '')) {
                continue;
            }

            $columns = array_combine($headings, array_pad($values, count($headings), null));
            $table = $columns['__table'];
            $key = $columns['__key'];
            $fields = json_decode($columns['__fields'] ?? '', true, 16, JSON_THROW_ON_ERROR);
            if (! in_array($table, $tables, true) || ! is_string($key) || $key === '' || isset($manifest[$table][$key])
                || ! is_array($fields) || ! array_is_list($fields)) {
                throw new DomainException('Katalog satırının kimliği veya tablosu geçersiz · '.$index);
            }
            foreach ($fields as $field) {
                if (! is_string($field) || str_starts_with($field, '__') || ! array_key_exists($field, $columns)) {
                    throw new DomainException('Katalog satırında geçersiz alan var · '.$index);
                }
            }
            $record = ProductSpreadsheetFormat::decode($columns, $format === 'xlsx', $fields);
            $nulls = json_decode($columns[ProductSpreadsheetFormat::NULLS], true, 32, JSON_THROW_ON_ERROR);
            foreach ($record as $field => $value) {
                if ($value === null && ! in_array($field, $nulls, true)) {
                    $record[$field] = '';
                }
            }
            if ($format === 'csv') {
                $record = array_map(fn (?string $value): ?string => $value !== null && str_starts_with($value, "'")
                    && ProductSpreadsheetExport::needsCsvEscape(substr($value, 1)) ? substr($value, 1) : $value, $record);
            }
            if (isset($record['specifications'])) {
                $record['specifications'] = json_decode($record['specifications'], true, 512, JSON_THROW_ON_ERROR);
            }
            if ($withProductMedia || $table !== 'media' || ($record['owner_type'] ?? null) !== 'product') {
                $manifest[$table][$key] = $record;
            }
        }
        if ($headings === []) {
            throw new DomainException('Katalog tablosunun başlıkları bulunamadı.');
        }
        if ($scopes !== []) {
            if (array_intersect($tables, $scopes) === []) {
                throw new DomainException('Dosya seçilen aktarım bölümünü içermiyor.');
            }
            foreach (array_diff(array_keys(CatalogPackageService::TABLE_SCOPES), $scopes) as $table) {
                $manifest[$table] = [];
            }
        }
        $this->packages->importTables($manifest);
    }

    private function write(string $path, string $format, array $manifest): void
    {
        $xlsx = $format === 'xlsx';
        $headings = array_fill_keys(self::PRIVATE_COLUMNS, true);
        $records = [];
        foreach ($manifest['scopes'] as $table) {
            foreach ($manifest[$table] as $key => $record) {
                $key = $table === 'settings' ? $record['group'].'.'.$record['name'] : (string) $key;
                $record = array_map(fn (mixed $value): mixed => is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : $value, $record);
                $encoded = ProductSpreadsheetFormat::encode($record, $xlsx);
                $headings += array_fill_keys(array_keys($encoded), true);
                $records[] = ['__table' => $table, '__key' => $key, '__fields' => json_encode(array_keys($record), JSON_THROW_ON_ERROR)] + $encoded;
            }
        }
        if (count($records) > 100000 || count($headings) > 16384) {
            throw new DomainException('Aktarım tablosu çok büyük. Daha az bölüm seçin.');
        }
        $header = array_keys($headings);
        $rows = (function () use ($manifest, $format, $header, $records): Generator {
            yield [self::MARKER, '1', $format, json_encode($manifest['scopes'], JSON_THROW_ON_ERROR)];
            yield $header;
            foreach ($records as $record) {
                yield array_map(fn (string $name): mixed => $record[$name] ?? null, $header);
            }
        })();

        if ($xlsx) {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->setTitle('Katalog');
                foreach ($rows as $offset => $row) {
                    foreach ($row as $column => $value) {
                        if ($value !== null) {
                            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column + 1).($offset + 1), (string) $value, DataType::TYPE_STRING);
                        }
                    }
                }
                (new XlsxWriter($book))->save($path);
            } finally {
                $book->disconnectWorksheets();
            }
        } else {
            $stream = fopen($path, 'wb');
            if ($stream === false) {
                throw new DomainException('CSV dosyası açılamadı.');
            }
            try {
                fwrite($stream, "\xEF\xBB\xBF");
                foreach ($rows as $row) {
                    $escaped = array_map(fn (mixed $value): mixed => is_string($value) && ProductSpreadsheetExport::needsCsvEscape($value) ? "'".$value : $value, $row);
                    if (fputcsv($stream, $escaped, ',', '"', '', "\n") === false) {
                        throw new DomainException('CSV satırı yazılamadı.');
                    }
                }
            } finally {
                fclose($stream);
            }
        }
        ProductSpreadsheetFormat::validateFile($path, $format);
    }

    private function readRows(string $path, string $format, bool $firstOnly = false): Generator
    {
        if ($format === 'csv') {
            $stream = fopen($path, 'rb');
            if ($stream === false) {
                throw new DomainException('CSV dosyası açılamadı.');
            }
            try {
                $index = 0;
                while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                    if (++$index === 1) {
                        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0] ?? '');
                    }
                    yield $index => $row;
                    if ($firstOnly) {
                        return;
                    }
                }
            } finally {
                fclose($stream);
            }

            return;
        }

        $reader = (new XlsxReader)->setReadDataOnly(true)->setReadEmptyCells(false);
        if ($firstOnly) {
            $reader->setReadFilter(new class implements IReadFilter
            {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row === 1 && $columnAddress === 'A';
                }
            });
        }
        $book = $reader->load($path);
        try {
            if ($book->getSheetCount() !== 1 && ! $firstOnly) {
                throw new DomainException('Katalog Excel dosyasında tek çalışma sayfası olmalıdır.');
            }
            $sheet = $book->getSheet(0);
            $lastColumn = $sheet->getHighestDataColumn();
            for ($row = 1, $last = $sheet->getHighestDataRow(); $row <= $last; $row++) {
                $values = $sheet->rangeToArray('A'.$row.':'.$lastColumn.$row, null, false, false)[0];
                yield $row => array_map(fn (mixed $value): ?string => $value === null ? null : (string) $value, $values);
            }
        } finally {
            $book->disconnectWorksheets();
        }
    }
}
