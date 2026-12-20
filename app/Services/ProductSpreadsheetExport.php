<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductTransfer;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use RuntimeException;

class ProductSpreadsheetExport extends StringValueBinder implements FromGenerator, WithCustomCsvSettings, WithCustomValueBinder, WithStrictNullComparison
{
    public int $writtenRows = 0;

    public const SEO_FIELDS = [
        'meta_title', 'meta_description', 'focus_keyword', 'og_title', 'og_description',
        'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social',
    ];

    public const HEADINGS = [
        'product_code', 'name', 'short_description', 'description', 'is_active',
        'is_featured', 'sort_order', 'category_slug', 'image_paths', 'product_id',
        'product_uuid', 'media_uuids', 'image_checksums',
        ...self::SEO_FIELDS, 'media_metadata', 'specifications', 'slug',
    ];

    /** @param list<int> $ids */
    public function __construct(private ProductTransfer $transfer, private array $ids, private bool $trackProgress = true) {}

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function getCsvSettings(): array
    {
        return ['delimiter' => ',', 'use_bom' => true, 'escape_character' => ''];
    }

    public function generator(): Generator
    {
        $stream = fopen('php://temp/maxmemory:1048576', 'w+');
        if ($stream === false) {
            throw new RuntimeException('Aktarımın geçici satır dosyası açılamadı.');
        }
        try {
            $extra = [];
            foreach ($this->rows() as $values) {
                $record = ProductSpreadsheetFormat::encode(ProductSpreadsheetFormat::record($values), true);
                foreach (array_keys($record) as $column) {
                    if (str_starts_with($column, '__chunk_')) {
                        $extra[$column] = true;
                    }
                }
                $line = json_encode($record, JSON_THROW_ON_ERROR)."\n";
                if (fwrite($stream, $line) !== strlen($line)) {
                    throw new RuntimeException('Aktarım satırı kaydedilemedi.');
                }
            }
            $parts = array_keys($extra);
            sort($parts, SORT_STRING);
            $headings = [...self::HEADINGS, ProductSpreadsheetFormat::NULLS, ProductSpreadsheetFormat::ENCODING, ...$parts];
            if (count($headings) > 16384) {
                throw new RuntimeException('Parçalı veri Excel sütun sınırını aşıyor. Daha az ürün seçin.');
            }
            yield [ProductSpreadsheetFormat::MARKER, ProductSpreadsheetFormat::VERSION, 'xlsx'];
            yield $headings;
            rewind($stream);
            while (($line = fgets($stream)) !== false) {
                $record = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                yield array_map(fn (string $column): mixed => $record[$column] ?? null, $headings);
            }
        } finally {
            fclose($stream);
        }
    }

    public function writeCsv(string $path): void
    {
        $stream = fopen($path, 'wb');
        if ($stream === false) {
            throw new RuntimeException('CSV dosyası açılamadı.');
        }
        try {
            if (fwrite($stream, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException('CSV dosyası yazılamadı.');
            }
            $headings = [...self::HEADINGS, ProductSpreadsheetFormat::NULLS];
            $this->writeCsvRow($stream, [ProductSpreadsheetFormat::MARKER, ProductSpreadsheetFormat::VERSION, 'csv']);
            $this->writeCsvRow($stream, $headings);
            foreach ($this->rows() as $values) {
                $record = ProductSpreadsheetFormat::encode(ProductSpreadsheetFormat::record($values), false);
                $row = array_map(fn (string $column): mixed => $record[$column], $headings);
                $this->writeCsvRow($stream, array_map(fn (mixed $value): mixed => is_string($value) && self::needsCsvEscape($value) ? "'".$value : $value, $row));
            }
            if (! fflush($stream)) {
                throw new RuntimeException('CSV dosyası tamamlanamadı.');
            }
        } finally {
            fclose($stream);
        }
    }

    /** @param resource $stream
     * @param list<mixed> $row */
    private function writeCsvRow($stream, array $row): void
    {
        if (fputcsv($stream, $row, ',', '"', '', "\n") === false) {
            throw new RuntimeException('CSV satırı yazılamadı.');
        }
    }

    /** @return Generator<int, list<mixed>> */
    private function rows(): Generator
    {
        $processed = 0;
        $lastProductId = null;
        $products = Product::query()->whereIntegerInRaw('id', $this->ids)->with([
            'category' => fn ($query) => $query->withTrashed(),
            'media' => fn ($query) => $query->orderBy('order_column')->orderBy('id'),
        ])->lazyById(200);

        $identity = app(CatalogIdentityService::class);
        foreach ($products as $product) {
            $mediaReferences = $product->media->mapWithKeys(
                fn ($media): array => [$media->id => $identity->reference($product, $media)],
            );
            $references = $product->getMedia('gallery')->map(fn ($media): array => $mediaReferences[$media->id]);
            $values = [
                $product->product_code,
                $product->name,
                $product->getRawOriginal('short_description'),
                $product->description,
                (int) $product->is_active,
                (int) $product->is_featured,
                $product->sort_order,
                $product->category?->slug,
                $references->pluck('path')->implode("\n"),
                $product->id,
                $product->uuid,
                $references->pluck('uuid')->implode("\n"),
                $references->pluck('checksum')->implode("\n"),
                ...array_map(fn (string $field): mixed => $product->getRawOriginal($field), self::SEO_FIELDS),
                json_encode($product->media->map(function ($media) use ($mediaReferences): array {
                    $reference = $mediaReferences[$media->id];

                    return [
                        'uuid' => $reference['uuid'], 'checksum' => $reference['checksum'],
                        'collection' => $media->collection_name, 'name' => $media->name,
                        'alt' => $media->getCustomProperty('alt'), 'order' => $media->order_column,
                    ];
                })->values()->all(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $product->getRawOriginal('specifications') === null ? null : json_encode($product->specifications, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $product->slug,
            ];
            yield $values;

            $processed++;
            $this->writtenRows = $processed;
            $lastProductId = $product->id;
            if ($this->trackProgress && $processed % 200 === 0) {
                $this->transfer->update(['processed_rows' => $processed]);
            }
        }

        if (! $this->trackProgress) {
            return;
        }
        $this->transfer->update([
            'processed_rows' => $processed,
            'total_rows' => $processed,
            'last_product_id' => $lastProductId,
        ]);
    }

    public static function needsCsvEscape(string $value): bool
    {
        return preg_match("/^[\t\r\n']|^[\x00-\x20]*[=+@-]/", $value) === 1;
    }
}
