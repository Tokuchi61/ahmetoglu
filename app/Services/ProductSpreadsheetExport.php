<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductTransfer;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class ProductSpreadsheetExport extends StringValueBinder implements FromGenerator, WithCustomCsvSettings, WithCustomValueBinder, WithHeadings, WithStrictNullComparison
{
    public const HEADINGS = [
        'product_code', 'name', 'short_description', 'description', 'is_active',
        'is_featured', 'sort_order', 'category_slugs', 'image_paths', 'product_id',
        'product_uuid', 'media_uuids', 'image_checksums',
    ];

    /** @param list<int> $ids */
    public function __construct(private ProductTransfer $transfer, private array $ids) {}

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
        $processed = 0;
        $lastProductId = null;
        $products = Product::query()->whereIntegerInRaw('id', $this->ids)->with([
            'categories',
            'media' => fn ($query) => $query->where('collection_name', 'gallery')->orderBy('order_column')->orderBy('id'),
        ])->lazyById(200);

        foreach ($products as $product) {
            $references = $product->getMedia('gallery')
                ->map(fn ($media): array => app(CatalogIdentityService::class)->reference($product, $media));
            $values = [
                $product->product_code,
                $product->name,
                $product->getRawOriginal('short_description'),
                $product->description,
                (int) $product->is_active,
                (int) $product->is_featured,
                $product->sort_order,
                $product->categories->pluck('slug')->sort()->implode("\n"),
                $references->pluck('path')->implode("\n"),
                $product->id,
                $product->uuid,
                $references->pluck('uuid')->implode("\n"),
                $references->pluck('checksum')->implode("\n"),
            ];
            yield $this->transfer->format === 'csv'
                ? array_map(fn ($value) => is_string($value) && self::needsCsvEscape($value) ? "'".$value : $value, $values)
                : $values;

            $processed++;
            $lastProductId = $product->id;
            if ($processed % 200 === 0) {
                $this->transfer->update(['processed_rows' => $processed]);
            }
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
