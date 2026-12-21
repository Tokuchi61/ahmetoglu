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

class ProductSpreadsheetImport extends StringValueBinder implements OnEachRow, WithChunkReading, WithCustomCsvSettings, WithCustomValueBinder, WithEvents
{
    private const IMPORT_HEADINGS = [...ProductSpreadsheetExport::HEADINGS, 'short_description'];

    /** @var array<int, string> */
    private array $headings = [];

    /** @var array<string, true> */
    private array $seenCodes = [];

    /** @var array<string, true> */
    private array $seenUuids = [];

    /** @var list<array{row: int, message: string}> */
    private array $errors = [];

    private int $processed = 0;

    private bool $versioned = false;

    private int $headerRow = 1;

    /** @param list<string> $seenCodes
     * @param list<string> $seenUuids */
    public function __construct(private ProductTransfer $transfer, private bool $staging = false, private ?int $rowId = null, array $seenCodes = [], array $seenUuids = [])
    {
        $this->seenCodes = array_fill_keys($seenCodes, true);
        $this->seenUuids = array_fill_keys($seenUuids, true);
    }

    public function chunkSize(): int
    {
        return 200;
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
                if ($total < 1 || $total > ProductTransfer::MAX_ROWS + 1) {
                    throw new DomainException('Dosyada başlık satırına ek olarak 1 ile 50.000 arasında ürün satırı olmalıdır.');
                }
                $this->transfer->update(['total_rows' => $total]);
            },
            AfterChunk::class => fn () => $this->saveProgress(),
        ];
    }

    public function onRow(Row $row): void
    {
        $values = $row->toArray(formatData: false);
        $this->consumeRow($values, $row->getIndex());
    }

    public function importCsv(string $path): void
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new DomainException('CSV dosyası okunamadı.');
        }
        try {
            $first = fgets($stream);
            if ($first === false) {
                throw new DomainException('CSV dosyası boş.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = ',';
            $columns = 0;
            foreach ([',', ';', "\t", '|'] as $candidate) {
                $count = count(str_getcsv($first, $candidate, '"', ''));
                if ($count > $columns) {
                    $columns = $count;
                    $delimiter = $candidate;
                }
            }
            rewind($stream);
            DB::transaction(function () use ($stream, $delimiter): void {
                $index = 0;
                while (($values = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
                    $index++;
                    if ($index === 1) {
                        $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0] ?? '');
                    }
                    $this->consumeRow($values, $index);
                }
                if (! feof($stream)) {
                    throw new DomainException('CSV dosyası tamamıyla okunamadı.');
                }
                if ($index <= $this->headerRow) {
                    throw new DomainException('Dosyada en az bir ürün satırı olmalıdır.');
                }
                $this->transfer->update(['total_rows' => $index - $this->headerRow]);
                $this->saveProgress();
            });
        } finally {
            fclose($stream);
        }
    }

    /** @param array<int, mixed> $values */
    public function consumeRow(array $values, int $index, bool $withProductMedia = true): void
    {
        if ($index === 1 && ($values[0] ?? null) === ProductSpreadsheetFormat::MARKER) {
            if (($values[1] ?? null) !== ProductSpreadsheetFormat::VERSION || ($values[2] ?? null) !== $this->transfer->format) {
                throw new DomainException('Ürün dosyasının sürümü veya biçimi desteklenmiyor.');
            }
            $this->versioned = true;
            $this->headerRow = 2;

            return;
        }
        if ($index === $this->headerRow) {
            $this->readHeadings($values);

            return;
        }

        $this->processed = $index - $this->headerRow;
        if ($this->processed > ProductTransfer::MAX_ROWS) {
            throw new DomainException('Dosyada en fazla 50.000 ürün satırı olabilir.');
        }
        $data = [];
        foreach ($this->headings as $column => $heading) {
            $value = $values[$column] ?? null;
            $data[$heading] = $this->cellValue($value, $heading);
        }
        try {
            foreach ($data as $value) {
                if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
                    throw new DomainException('Satır geçerli UTF-8 metin içermiyor.');
                }
            }
            if ($this->versioned) {
                $data = ProductSpreadsheetFormat::decode($data, $this->transfer->format === 'xlsx', self::IMPORT_HEADINGS);
                $data['_spreadsheet_version'] = '2';
            }
        } catch (DomainException $exception) {
            $data = ['_spreadsheet_error' => $exception->getMessage()];
        }

        if ($this->staging) {
            if (! $withProductMedia) {
                $data = Arr::except($data, ['image_paths', 'media_uuids', 'image_checksums', 'media_metadata']);
            }
            DB::table('product_transfer_rows')->insertOrIgnore([
                'transfer_id' => $this->transfer->id, 'row_number' => $index,
                'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'normalized_code' => isset($data['product_code']) ? Str::limit(Str::lower($data['product_code']), 100, '') : null,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);

            return;
        }

        $message = $this->processData($data);
        if ($message !== null) {
            $this->addError($index, $message);
        }
    }

    /** @param array<string, string|null> $data */
    public function processData(array $data): ?string
    {
        if (isset($data['_spreadsheet_error'])) {
            return $data['_spreadsheet_error'];
        }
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

    /** @return array{headings: array<int, string>, versioned: bool, headerRow: int} */
    public function preparationState(): array
    {
        return ['headings' => $this->headings, 'versioned' => $this->versioned, 'headerRow' => $this->headerRow];
    }

    /** @param array{headings: array<int, string>, versioned: bool, headerRow: int} $state */
    public function restorePreparationState(array $state): void
    {
        $this->headings = $state['headings'];
        $this->versioned = $state['versioned'];
        $this->headerRow = $state['headerRow'];
    }

    /** @param array<int, mixed> $values */
    private function readHeadings(array $values): void
    {
        $parts = [];
        foreach ($values as $index => $value) {
            $heading = Str::lower(trim((string) $value));
            if ($heading === 'category_slugs') {
                $heading = 'category_slug';
            }
            $known = in_array($heading, self::IMPORT_HEADINGS, true);
            if ($this->versioned && preg_match('/^__chunk_(.+)_([0-9]{4,5})$/D', $heading, $matches)) {
                $part = (int) $matches[2];
                if (! in_array($matches[1], self::IMPORT_HEADINGS, true) || $part !== ($parts[$matches[1]] ?? 0) + 1) {
                    throw new DomainException('Excel parça sütunları eksik veya yanlış sırada.');
                }
                $parts[$matches[1]] = $part;
                $known = true;
            }
            if ($this->versioned && in_array($heading, [ProductSpreadsheetFormat::NULLS, ProductSpreadsheetFormat::ENCODING], true)) {
                $known = true;
            }
            if (! $known) {
                if ($this->versioned && str_starts_with($heading, '__')) {
                    throw new DomainException('Dosyada bilinmeyen teknik sütun var.');
                }

                continue;
            }
            if (in_array($heading, $this->headings, true)) {
                throw new DomainException('Dosyada yinelenen ürün sütunları var.');
            }
            $this->headings[$index] = $heading;
        }

        if (! in_array('name', $this->headings, true)
            || (! in_array('product_code', $this->headings, true) && ! in_array('product_uuid', $this->headings, true))
            || ($this->versioned && ! in_array(ProductSpreadsheetFormat::NULLS, $this->headings, true))
            || ($this->versioned && $this->transfer->format === 'xlsx' && ! in_array(ProductSpreadsheetFormat::ENCODING, $this->headings, true))) {
            throw new DomainException('Başlıkta name ile product_code veya product_uuid sütunları bulunmalıdır.');
        }
    }

    private function cellValue(mixed $value, string $heading): ?string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        $text = (string) $value;
        if ($this->transfer->format === 'csv' && str_starts_with($text, "'") && ProductSpreadsheetExport::needsCsvEscape(substr($text, 1))) {
            $text = substr($text, 1);
        }

        if (in_array($heading, ['product_code', 'product_uuid', 'slug', 'category_slug', 'is_active', 'is_featured', 'sort_order', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'], true)) {
            $text = trim($text);
        }

        return ! $this->versioned && $text === '' ? null : $text;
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
            'product_code' => ['required_without:product_uuid', 'nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'category_slug' => ['nullable', 'string', 'max:180'],
            'category_slugs' => ['nullable', 'string', 'max:10000'],
            'image_paths' => ['nullable', 'string'],
            'media_uuids' => ['nullable', 'string'],
            'image_checksums' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string'],
            'focus_keyword' => ['nullable', 'string', 'max:255'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string'],
            'og_image_alt' => ['nullable', 'string', 'max:255'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:2048'],
            'is_indexable' => ['nullable', 'boolean'],
            'is_followable' => ['nullable', 'boolean'],
            'use_title_suffix' => ['nullable', 'boolean'],
            'custom_social' => ['nullable', 'boolean'],
            'media_metadata' => ['nullable', 'json'],
            'specifications' => ['nullable', 'json'],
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

        $code = filled($values['product_code'] ?? null) ? Str::lower($values['product_code']) : null;
        if ($code !== null && isset($this->seenCodes[$code])) {
            throw ValidationException::withMessages(['product_code' => 'Ürün kodu dosyada birden fazla kez kullanılmış.']);
        }
        if (isset($values['product_uuid'], $this->seenUuids[$values['product_uuid']])) {
            throw ValidationException::withMessages(['product_uuid' => 'Ürün UUID dosyada birden fazla kez kullanılmış.']);
        }

        DB::transaction(function () use ($values, $code, $data): void {
            $byCode = $code !== null ? Product::withTrashed()->where('product_code', $values['product_code'])->lockForUpdate()->first() : null;
            $uuid = $values['product_uuid'] ?? null;
            $byUuid = $uuid ? Product::withTrashed()->where('uuid', $uuid)->lockForUpdate()->first() : null;
            if (($uuid && $byCode && $byCode->uuid !== $uuid)
                || ($byUuid && $byUuid->product_code !== ($values['product_code'] ?? null))) {
                throw ValidationException::withMessages(['product_uuid' => 'Ürün UUID ile ürün kodu çakışıyor. Eski dosyayı güncel ürün koduyla düzeltin.']);
            }
            $product = $byUuid ?? $byCode ?? new Product;
            if (! $product->exists) {
                $product->uuid = $uuid ?? (string) Str::uuid();
            }
            if ($product->trashed()) {
                throw ValidationException::withMessages(['product_code' => 'Bu ürün kodu çöp kutusundaki bir ürüne ait.']);
            }

            $fields = Arr::except($values, ['product_uuid', 'category_slug', 'category_slugs', 'image_paths', 'media_uuids', 'image_checksums', 'media_metadata', 'specifications', 'related_uuids']);
            foreach (['is_active', 'is_featured', 'sort_order', 'use_title_suffix', 'custom_social'] as $key) {
                if (($fields[$key] ?? null) === null) {
                    unset($fields[$key]);
                }
            }

            $categoryIds = $this->categoryIds($values['category_slug'] ?? $values['category_slugs'] ?? null, $product->category_id);
            if ($categoryIds !== null) {
                $fields['category_id'] = $categoryIds[0] ?? null;
            } elseif (($data['_spreadsheet_version'] ?? null) === '2' && array_key_exists('category_slug', $values) && $values['category_slug'] === null) {
                $fields['category_id'] = null;
            }
            $images = app(CatalogIdentityService::class)->imageSources($product, $values);
            $originalMediaIds = $product->getMedia('gallery')->modelKeys();

            $product->fill($fields)->save();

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

        if ($code !== null) {
            $this->seenCodes[$code] = true;
        }
        if (isset($values['product_uuid'])) {
            $this->seenUuids[$values['product_uuid']] = true;
        }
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
        if (array_key_exists('specifications', $values) && $values['specifications'] === null) {
            $product->update(['specifications' => null]);
        } elseif (isset($values['specifications'])) {
            $specifications = json_decode($values['specifications'], true, flags: JSON_THROW_ON_ERROR);
            validator(['specifications' => $specifications], [
                'specifications' => ['array', 'max:100'],
                'specifications.*.name' => ['required', 'string', 'max:100'],
                'specifications.*.value' => ['required', 'string', 'max:500'],
                'specifications.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            ])->validate();
            $product->update(['specifications' => array_map(fn (array $entry): array => Arr::only($entry, ['name', 'value', 'sort_order']), $specifications)]);
        }
    }

    /** @return list<int>|null */
    private function categoryIds(?string $value, ?int $existingCategoryId = null): ?array
    {
        if ($value === null) {
            return null;
        }

        $slugs = $this->split($value);
        if (count($slugs) !== 1) {
            throw ValidationException::withMessages(['category_slug' => 'Her ürün için tam olarak bir kategori belirtilmelidir.']);
        }
        $categories = Category::withTrashed()->whereIn('slug', $slugs)
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $existingCategoryId))->pluck('id', 'slug');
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
