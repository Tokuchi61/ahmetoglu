<?php

namespace App\Services;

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

    public function export(string $path, string $format, array $scopes): void
    {
        $manifest = $this->packages->exportTables($scopes);
        $temporary = $path.'.'.Str::uuid();
        try {
            if ($format === 'zip') {
                $this->write($temporary.'.xlsx', 'xlsx', $manifest);
                $this->write($temporary.'.csv', 'csv', $manifest);
                $zip = new ZipArchive;
                if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                    throw new DomainException('Aktarım ZIP dosyası oluşturulamadı.');
                }
                $added = $zip->addFile($temporary.'.xlsx', 'katalog.xlsx') && $zip->addFile($temporary.'.csv', 'katalog.csv');
                if (! $zip->close() || ! $added) {
                    throw new DomainException('Excel ve CSV dosyaları ZIP içine yazılamadı.');
                }
            } else {
                $this->write($temporary, $format, $manifest);
            }

            if (! rename($temporary, $path)) {
                throw new DomainException('Aktarım dosyası yayımlanamadı.');
            }
        } finally {
            File::delete([$temporary, $temporary.'.xlsx', $temporary.'.csv']);
        }
    }

    public function import(string $path, string $format): void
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
            $manifest[$table][$key] = $record;
        }
        if ($headings === []) {
            throw new DomainException('Katalog tablosunun başlıkları bulunamadı.');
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
