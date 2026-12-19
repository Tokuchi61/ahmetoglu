<?php

namespace App\Services;

use App\Models\CatalogMedia;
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

    /** @param list<string> $seenCodes */
    public function __construct(private ProductTransfer $transfer, private bool $staging = false, private ?int $rowId = null, array $seenCodes = [])
    {
        $this->seenCodes = array_fill_keys($seenCodes, true);
    }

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

        if ($this->staging) {
            DB::table('product_transfer_rows')->insertOrIgnore([
                'transfer_id' => $this->transfer->id, 'row_number' => $row->getIndex(),
                'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'normalized_code' => isset($data['product_code']) ? Str::limit(Str::lower($data['product_code']), 100, '') : null,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);

            return;
        }

        $message = $this->processData($data);
        if ($message !== null) {
            $this->addError($row->getIndex(), $message);
        }
    }

    /** @param array<string, string|null> $data */
    public function processData(array $data): ?string
    {
        if (count(array_filter($data, fn (?string $value): bool => $value !== null)) === 0) {
            return null;
        }

        try {
            $this->saveProduct($data);
        } catch (ValidationException $exception) {
            return $exception->validator->errors()->first();
        } catch (UniqueConstraintViolationException) {
            return 'Ürün kodu veya ürün adı çakıştı. Satırı kontrol edip yeniden deneyin.';
        } catch (FileCannotBeAdded|CouldNotLoadImage|UnsupportedImageFormat) {
            return 'Görsel galeriye eklenemedi.';
        }

        return null;
    }

    public function saveProgress(): void
    {
        if ($this->staging) {
            return;
        }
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
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string'],
            'focus_keyword' => ['nullable', 'string', 'max:255'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string'],
            'og_image_alt' => ['nullable', 'string', 'max:255'],
            'canonical_url' => ['nullable', 'url', 'max:2000'],
            'is_indexable' => ['nullable', 'boolean'],
            'is_followable' => ['nullable', 'boolean'],
            'use_title_suffix' => ['nullable', 'boolean'],
            'custom_social' => ['nullable', 'boolean'],
            'media_metadata' => ['nullable', 'json', 'max:32767'],
            'specifications' => ['nullable', 'json', 'max:32767'],
            'related_uuids' => ['nullable', 'string', 'max:16000'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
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

            $fields = Arr::except($values, ['product_uuid', 'category_slugs', 'image_paths', 'media_uuids', 'image_checksums', 'media_metadata', 'specifications', 'related_uuids']);
            foreach (['is_active', 'is_featured', 'sort_order'] as $key) {
                if (($fields[$key] ?? null) === null) {
                    unset($fields[$key]);
                }
            }

            $categoryIds = $this->categoryIds($values['category_slugs'] ?? null);
            $images = app(CatalogIdentityService::class)->imageSources($product, $values);
            $originalMediaIds = $product->getMedia('gallery')->modelKeys();

            $product->fill($fields)->save();
            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
            }

            try {
                foreach ($images as $image) {
                    $deferred = config('media-library.defer_import_conversions', false);
                    config(['media-library.defer_import_conversions' => $this->rowId !== null]);
                    try {
                        $media = $product->addMedia($image['source'])->preservingOriginal()
                            ->withProperties($image['uuid'] ? ['uuid' => $image['uuid']] : [])
                            ->withCustomProperties(['import_source' => $image['path']])
                            ->toMediaCollection('gallery');
                    } finally {
                        config(['media-library.defer_import_conversions' => $deferred]);
                    }
                    if ($media->original_checksum !== $image['checksum']) {
                        throw ValidationException::withMessages(['image_paths' => 'Görsel işlem sırasında değişti. Satır kaydedilmedi.']);
                    }
                    if ($this->rowId !== null) {
                        DB::table('product_transfer_media')->insert([
                            'transfer_id' => $this->transfer->id, 'row_id' => $this->rowId, 'media_id' => $media->id,
                            'media_uuid' => $media->uuid, 'product_uuid' => $product->uuid, 'checksum' => $media->original_checksum,
                            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        ProductTransfer::whereKey($this->transfer->id)->increment('media_total');
                    }
                }
                $this->restoreMetadata($product, $values);
            } catch (Throwable $exception) {
                $product->media()->where('collection_name', 'gallery')->whereNotIn('id', $originalMediaIds)
                    ->get()->each->delete();

                throw $exception;
            }
        });

        $this->seenCodes[$code] = true;
    }

    /** @param array<string, string|null> $values */
    private function restoreMetadata(Product $product, array $values): void
    {
        if (isset($values['media_metadata'])) {
            $metadata = json_decode($values['media_metadata'], true, flags: JSON_THROW_ON_ERROR);
            validator(['media' => $metadata], [
                'media' => ['array'],
                'media.*.uuid' => ['required', 'uuid', 'distinct'],
                'media.*.checksum' => ['required', 'regex:/^[a-f0-9]{64}$/'],
                'media.*.collection' => ['required', 'in:gallery,social_image,documents'],
                'media.*.name' => ['required', 'string', 'max:255'],
                'media.*.alt' => ['nullable', 'string', 'max:1000'],
                'media.*.order' => ['nullable', 'integer', 'min:0'],
            ])->validate();
            foreach ($metadata as $entry) {
                $media = CatalogMedia::query()->where('uuid', $entry['uuid'])->first();
                if (! $media || $media->collection_name !== $entry['collection']
                    || app(CatalogIdentityService::class)->reference($product, $media)['checksum'] !== $entry['checksum']) {
                    throw ValidationException::withMessages(['media_metadata' => 'Medya bilgisi kayıtlı UUID, sahiplik veya dosya özetiyle eşleşmiyor.']);
                }
                $media->name = $entry['name'];
                $media->order_column = $entry['order'] ?? null;
                $media->setCustomProperty('alt', $entry['alt'] ?? null)->save();
            }
        }
        if (isset($values['specifications'])) {
            $specifications = json_decode($values['specifications'], true, flags: JSON_THROW_ON_ERROR);
            validator(['specifications' => $specifications], [
                'specifications' => ['array', 'max:100'],
                'specifications.*.name' => ['required', 'string', 'max:100'],
                'specifications.*.value' => ['required', 'string', 'max:500'],
                'specifications.*.sort_order' => ['required', 'integer', 'min:0'],
            ])->validate();
            $product->specifications()->delete();
            $product->specifications()->createMany(array_map(fn (array $entry): array => Arr::only($entry, ['name', 'value', 'sort_order']), $specifications));
        }
        if (isset($values['related_uuids'])) {
            $uuids = $this->split($values['related_uuids']);
            $ids = Product::query()->whereIn('uuid', $uuids)->whereKeyNot($product->id)->pluck('id', 'uuid');
            if (count($uuids) !== $ids->count()) {
                throw ValidationException::withMessages(['related_uuids' => 'İlişkili ürün UUID bulunamadı veya ürün kendisiyle eşleştirilmiş.']);
            }
            $product->relatedProducts()->sync($ids->values()->all());
        }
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
