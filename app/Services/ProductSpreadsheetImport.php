<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithColumnLimit;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterChunk;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use Spatie\Image\Exceptions\CouldNotLoadImage;
use Spatie\Image\Exceptions\UnsupportedImageFormat;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Throwable;

class ProductSpreadsheetImport extends StringValueBinder implements OnEachRow, WithChunkReading, WithColumnLimit, WithCustomCsvSettings, WithCustomValueBinder, WithEvents
{
    /** @var array<int, string> */
    private array $headings = [];

    /** @var array<string, true> */
    private array $seenCodes = [];

    /** @var list<array{row: int, message: string}> */
    private array $errors = [];

    private int $processed = 0;

    public function __construct(private ProductTransfer $transfer) {}

    public function chunkSize(): int
    {
        return 200;
    }

    public function endColumn(): string
    {
        return 'AF';
    }

    public function getCsvSettings(): array
    {
        return ['delimiter' => null, 'input_encoding' => 'UTF-8', 'escape_character' => ''];
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event): void {
                $sheets = array_values($event->getReader()->getTotalRows());
                if (count($sheets) !== 1) {
                    throw new DomainException('Ürün dosyasında tek çalışma sayfası olmalıdır.');
                }

                $total = max(0, $sheets[0] - 1);
                if ($total < 1 || $total > ProductTransfer::MAX_ROWS) {
                    throw new DomainException('Dosyada başlık satırına ek olarak 1 ile 5.000 arasında ürün satırı olmalıdır.');
                }
                $this->transfer->update(['total_rows' => $total]);
            },
            AfterChunk::class => fn () => $this->saveProgress(),
        ];
    }

    public function onRow(Row $row): void
    {
        $values = $row->toArray(formatData: false, endColumn: $this->endColumn());
        if ($row->getIndex() === 1) {
            $this->readHeadings($values);

            return;
        }

        $this->processed = $row->getIndex() - 1;
        $data = [];
        foreach ($this->headings as $index => $heading) {
            $value = $values[$index] ?? null;
            $data[$heading] = $this->cellValue($value);
        }

        if (count(array_filter($data, fn (?string $value): bool => $value !== null)) === 0) {
            return;
        }

        try {
            $this->saveProduct($data);
        } catch (ValidationException $exception) {
            $this->addError($row->getIndex(), $exception->validator->errors()->first());
        } catch (UniqueConstraintViolationException) {
            $this->addError($row->getIndex(), 'Ürün kodu veya ürün adı çakıştı. Satırı kontrol edip yeniden deneyin.');
        } catch (FileCannotBeAdded|CouldNotLoadImage|UnsupportedImageFormat) {
            $this->addError($row->getIndex(), 'Görsel galeriye eklenemedi.');
        }
    }

    public function saveProgress(): void
    {
        $this->transfer->update(['processed_rows' => $this->processed, 'row_errors' => $this->errors]);
    }

    /** @param array<int, mixed> $values */
    private function readHeadings(array $values): void
    {
        foreach ($values as $index => $value) {
            $heading = Str::lower(trim((string) $value));
            if (! in_array($heading, ProductSpreadsheetExport::HEADINGS, true)) {
                continue;
            }
            if (in_array($heading, $this->headings, true)) {
                throw new DomainException('Dosyada yinelenen ürün sütunları var.');
            }
            $this->headings[$index] = $heading;
        }

        if (! in_array('product_code', $this->headings, true) || ! in_array('name', $this->headings, true)) {
            throw new DomainException('İlk satırda product_code ve name sütunları bulunmalıdır.');
        }
    }

    private function cellValue(mixed $value): ?string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        $text = (string) $value;
        if ($this->transfer->format === 'csv' && str_starts_with($text, "'") && ProductSpreadsheetExport::needsCsvEscape(substr($text, 1))) {
            $text = substr($text, 1);
        }

        $text = trim($text);

        return $text === '' ? null : $text;
    }

    private function addError(int $row, string $message): void
    {
        $this->errors[] = ['row' => $row, 'message' => $message];
    }

    /** @param array<string, string|null> $data */
    private function saveProduct(array $data): void
    {
        $values = validator($data, [
            'product_uuid' => ['nullable', 'uuid'],
            'product_code' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:16000'],
            'description' => ['nullable', 'string', 'max:32767'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'category_slugs' => ['nullable', 'string', 'max:10000'],
            'image_paths' => ['nullable', 'string', 'max:10000'],
            'media_uuids' => ['nullable', 'string', 'max:10000'],
            'image_checksums' => ['nullable', 'string', 'max:16000'],
        ], ['boolean' => ':attribute 0 veya 1 olmalıdır.'], [
            'product_code' => 'ürün kodu',
            'name' => 'ürün adı',
            'is_active' => 'aktif durumu',
            'is_featured' => 'öne çıkan durumu',
            'sort_order' => 'sıra',
            'image_paths' => 'görsel yolları',
            'category_slugs' => 'kategori adresleri',
        ])->validate();

        $code = Str::lower($values['product_code']);
        if (isset($this->seenCodes[$code])) {
            throw ValidationException::withMessages(['product_code' => 'Ürün kodu dosyada birden fazla kez kullanılmış.']);
        }

        DB::transaction(function () use ($values): void {
            $byCode = Product::withTrashed()->where('product_code', $values['product_code'])->lockForUpdate()->first();
            $uuid = $values['product_uuid'] ?? null;
            $byUuid = $uuid ? Product::withTrashed()->where('uuid', $uuid)->lockForUpdate()->first() : null;
            if (($uuid && $byCode && $byCode->uuid !== $uuid)
                || ($byUuid && $byUuid->product_code !== $values['product_code'])) {
                throw ValidationException::withMessages(['product_uuid' => 'Ürün UUID ile ürün kodu çakışıyor. Eski dosyayı güncel ürün koduyla düzeltin.']);
            }
            $product = $byUuid ?? $byCode ?? new Product;
            if (! $product->exists) {
                $product->uuid = $uuid ?? (string) Str::uuid();
            }
            if ($product->trashed()) {
                throw ValidationException::withMessages(['product_code' => 'Bu ürün kodu çöp kutusundaki bir ürüne ait.']);
            }

            $fields = Arr::except($values, ['product_uuid', 'category_slugs', 'image_paths', 'media_uuids', 'image_checksums']);
            foreach (['is_active', 'is_featured', 'sort_order'] as $key) {
                if (($fields[$key] ?? null) === null) {
                    unset($fields[$key]);
                }
            }

            $categoryIds = $this->categoryIds($values['category_slugs'] ?? null);
            $images = app(CatalogIdentityService::class)->imageSources($product, $values);
            $originalMediaIds = $images === [] ? [] : $product->getMedia('gallery')->modelKeys();

            $product->fill($fields)->save();
            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
            }

            try {
                foreach ($images as $image) {
                    $media = $product->addMedia($image['source'])->preservingOriginal()
                        ->withProperties($image['uuid'] ? ['uuid' => $image['uuid']] : [])
                        ->withCustomProperties(['import_source' => $image['path']])
                        ->toMediaCollection('gallery');
                    if ($media->original_checksum !== $image['checksum']) {
                        throw ValidationException::withMessages(['image_paths' => 'Görsel işlem sırasında değişti. Satır kaydedilmedi.']);
                    }
                }
            } catch (Throwable $exception) {
                $product->media()->where('collection_name', 'gallery')->whereNotIn('id', $originalMediaIds)
                    ->get()->each->delete();

                throw $exception;
            }
        });

        $this->seenCodes[$code] = true;
    }

    /** @return list<int>|null */
    private function categoryIds(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $slugs = $this->split($value);
        $categories = Category::query()->whereIn('slug', $slugs)->pluck('id', 'slug');
        if (array_diff($slugs, $categories->keys()->all()) !== []) {
            throw ValidationException::withMessages(['category_slugs' => 'Kategori adreslerinden biri bulunamadı.']);
        }

        return $categories->values()->all();
    }

    /** @return list<string> */
    private function split(string $value): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), preg_split('/[\r\n|]+/', $value)), fn (string $part): bool => $part !== '')));
    }
}
