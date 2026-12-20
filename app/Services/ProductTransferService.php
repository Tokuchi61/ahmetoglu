<?php

namespace App\Services;

use App\Jobs\ProcessProductTransfer;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductTransferService
{
    public const FORMATS = ['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)'];

    public const MAX_FILE_KILOBYTES = ProductTransfer::MAX_FILE_KILOBYTES;

    /** @return array<string, string> */
    public function files(string $directory): array
    {
        $extensions = $directory === 'backup' ? ['zip'] : [...array_keys(self::FORMATS), 'zip'];

        return collect(Storage::disk('local')->files($directory))
            ->filter(fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true))
            ->filter(fn (string $path): bool => $this->privateFile($directory, basename($path)) !== null)
            ->mapWithKeys(fn (string $path): array => [basename($path) => basename($path)])
            ->sortDesc()
            ->all();
    }

    public function privateFile(string $directory, string $filename): ?string
    {
        if (! in_array($directory, ['backup', 'import', 'export'], true)
            || $filename === '' || strpbrk($filename, "/\\:\0") !== false) {
            return null;
        }

        $disk = Storage::disk('local');
        $folder = $disk->path($directory);
        $root = realpath($folder);
        $candidate = $disk->path($directory.'/'.$filename);
        $resolved = realpath($candidate);

        return $root !== false && $resolved !== false && ! is_link($folder) && ! is_link($candidate)
            && dirname($resolved) === $root && is_file($resolved) ? $resolved : null;
    }

    public function queueImport(User $user, ?UploadedFile $upload, ?string $filename, bool $withProductMedia = true, array $scopes = []): ProductTransfer
    {
        $disk = Storage::disk('local');
        $name = $upload ? $upload->getClientOriginalName() : ($filename ?? '');
        $format = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $path = $upload ? $upload->getRealPath() : $this->privateFile('import', $name);

        if (! isset(self::FORMATS[$format]) || ! $path || ! is_file($path) || filesize($path) > self::MAX_FILE_KILOBYTES * 1024) {
            throw ValidationException::withMessages(['file' => '10 MB veya daha küçük bir XLSX ya da CSV dosyası seçin.']);
        }

        $identifier = (string) Str::uuid();
        $snapshot = "import/.processing/{$identifier}.{$format}";
        $uploadedPath = null;

        try {
            if ($upload) {
                $base = Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 70, '') ?: 'urunler';
                $name = "{$base}_{$identifier}.{$format}";
                $uploadedPath = $upload->storeAs('import', $name, ['disk' => 'local', 'visibility' => 'private']);
                if (! $uploadedPath) {
                    throw new RuntimeException('İçe aktarma dosyası kaydedilemedi.');
                }
            }

            if (! $disk->copy($uploadedPath ?: "import/{$name}", $snapshot)) {
                throw new RuntimeException('İçe aktarma dosyasının çalışma kopyası oluşturulamadı.');
            }

            if (app(CatalogSpreadsheet::class)->recognizes($disk->path($snapshot), $format)) {
                return $this->queueCatalogSpreadsheet($user, 'import', $format, $name, $snapshot, $scopes, $withProductMedia);
            }
            if ($scopes !== [] && ! in_array('products', $scopes, true)) {
                throw ValidationException::withMessages(['file' => 'Bu dosya ürün aktarımına ait. Seçilen bölüme uygun bir dosya yükleyin.']);
            }

            return DB::transaction(function () use ($user, $format, $name, $snapshot, $withProductMedia): ProductTransfer {
                $transfer = $this->queue($user, 'import', $format, $name, $snapshot);
                if (! $withProductMedia) {
                    DB::table('product_transfer_rows')->insert([
                        'transfer_id' => $transfer->id, 'row_number' => 0, 'status' => 'preparing',
                        'payload' => json_encode(['index' => 0, 'offset' => 0, 'with_product_media' => false], JSON_THROW_ON_ERROR),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                return $transfer;
            });
        } catch (Throwable $exception) {
            $disk->delete(array_filter([$snapshot, $uploadedPath]));

            throw $exception;
        }
    }

    /** @param list<UploadedFile> $uploads
     * @param list<string> $filenames
     * @return list<ProductTransfer> */
    public function queueImports(User $user, array $uploads = [], array $filenames = []): array
    {
        if ($uploads !== [] && $filenames !== []) {
            throw ValidationException::withMessages(['file' => 'Yükleme veya klasör seçimi kaynaklarından yalnızca birini kullanın.']);
        }
        if (count($uploads) + count($filenames) < 1 || count($uploads) + count($filenames) > 50) {
            throw ValidationException::withMessages(['file' => '1 ile 50 arasında ürün dosyası seçin.']);
        }
        $created = [];
        try {
            return DB::transaction(function () use ($user, $uploads, $filenames, &$created): array {
                foreach ($uploads as $upload) {
                    $created[] = $this->queueImport($user, $upload, null);
                }
                foreach ($filenames as $filename) {
                    $created[] = $this->queueImport($user, null, $filename);
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($created as $transfer) {
                Storage::disk('local')->delete($transfer->path);
                if ($uploads !== []) {
                    Storage::disk('local')->delete('import/'.$transfer->filename);
                }
            }

            throw $exception;
        }
    }

    public function queueExport(User $user, string $format, int $limit = ProductTransfer::MAX_ROWS, int $afterProductId = 0): ProductTransfer
    {
        validator(
            ['format' => $format, 'limit' => $limit, 'after' => $afterProductId],
            ['format' => ['required', 'in:xlsx,csv'], 'limit' => ['integer', 'between:1,'.ProductTransfer::MAX_ROWS], 'after' => ['integer', 'min:0']],
        )->validate();

        $products = Product::query()->where('id', '>', $afterProductId)->orderBy('id')->limit($limit + 1)->get(['id', 'uuid']);
        if ($products->count() > $limit) {
            if ($limit === ProductTransfer::MAX_ROWS) {
                throw ValidationException::withMessages(['limit' => 'Bir aktarımda en fazla 50.000 ürün seçilebilir.']);
            }
            $products = $products->take($limit);
        }
        $filename = 'urunler_'.now('Europe/Istanbul')->format('Y-m-d_H-i-s').'_'.Str::lower(Str::random(8))
            .($products->count() > ProductTransfer::EXPORT_PART_ROWS ? '.zip' : '_001.'.$format);

        return DB::transaction(function () use ($user, $format, $filename, $limit, $afterProductId, $products): ProductTransfer {
            $transfer = $this->queue($user, 'export', $format, $filename, 'export/'.$filename, $limit, $afterProductId);
            app(ProductExportPipeline::class)->prepare($transfer, $products->toArray());

            return $transfer;
        });
    }

    public function queuePackage(User $user, array $scopes, ?string $filename = null): ProductTransfer
    {
        $scopes = app(CatalogPackageService::class)->scopes($scopes);
        $identifier = Str::uuid()->toString();
        $direction = $filename === null ? 'export' : 'import';
        $filename ??= 'katalog-'.$identifier.'.zip';
        $path = $direction === 'export' ? 'export/'.$filename : 'import/.processing/'.$identifier.'.zip';
        $disk = Storage::disk('local');
        if ($direction === 'import' && (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'zip'
            || $this->privateFile('import', $filename) === null || ! $disk->copy('import/'.$filename, $path))) {
            throw ValidationException::withMessages(['packageFile' => 'Geçerli bir katalog ZIP dosyası seçin.']);
        }

        try {
            return DB::transaction(function () use ($user, $scopes, $direction, $filename, $path): ProductTransfer {
                $transfer = $this->queue($user, $direction, 'zip', $filename, $path);
                DB::table('product_transfer_rows')->insert([
                    'transfer_id' => $transfer->id, 'row_number' => 0, 'status' => 'metadata',
                    'payload' => json_encode(['scopes' => $scopes], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                return $transfer;
            });
        } catch (Throwable $error) {
            if ($direction === 'import') {
                $disk->delete($path);
            }

            throw $error;
        }
    }

    public function queueCatalogExport(User $user, string $format, array $scopes): ProductTransfer
    {
        validator(['format' => $format], ['format' => ['required', 'in:xlsx,csv,zip']])->validate();
        $scopes = app(CatalogPackageService::class)->scopes($scopes);
        $filename = $this->catalogExportName($scopes, $format);

        return $this->queueCatalogSpreadsheet($user, 'export', $format, $filename, 'export/'.$filename, $scopes);
    }

    private function catalogExportName(array $scopes, string $format): string
    {
        $prefix = in_array('products', $scopes, true) && array_diff($scopes, ['products', 'media']) === [] ? 'products' : 'katalog';

        return $prefix.'_'.now('Europe/Istanbul')->format('Y-m-d_H-i-s-u').'.'.$format;
    }

    private function queueCatalogSpreadsheet(User $user, string $direction, string $format, string $filename, string $path, array $scopes = [], bool $withProductMedia = true): ProductTransfer
    {
        return DB::transaction(function () use ($user, $direction, $format, $filename, $path, $scopes, $withProductMedia): ProductTransfer {
            $transfer = $this->queue($user, $direction, 'data', $filename, $path);
            DB::table('product_transfer_rows')->insert([
                'transfer_id' => $transfer->id, 'row_number' => 0, 'status' => 'metadata',
                'payload' => json_encode(['format' => $format, 'scopes' => $scopes, 'with_product_media' => $withProductMedia], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $transfer;
        });
    }

    public function processPackage(ProductTransfer $transfer): void
    {
        $metadata = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->first();
        $payload = json_decode($metadata->payload ?? 'null', true, flags: JSON_THROW_ON_ERROR);
        $disk = Storage::disk('local');
        $path = $disk->path($transfer->path);
        $packages = app(CatalogPackageService::class);
        $spreadsheet = $transfer->format === 'data' ? app(CatalogSpreadsheet::class) : null;
        if ($spreadsheet && (! is_array($payload['scopes'] ?? null)
            || ! in_array($payload['format'] ?? null, $transfer->direction === 'import' ? ['xlsx', 'csv'] : ['xlsx', 'csv', 'zip'], true))) {
            throw new DomainException('Bu aktarımın biçim bilgisi geçersiz. Yeni bir aktarım başlatın.');
        }
        if ($transfer->direction === 'export') {
            $disk->makeDirectory('export');
            if ($spreadsheet && $payload['format'] !== 'zip') {
                if (str_starts_with($transfer->filename, 'katalog-') && ! is_file($path)) {
                    $filename = $this->catalogExportName($payload['scopes'], $payload['format']);
                    $transfer->update(['filename' => $filename, 'path' => 'export/'.$filename]);
                    $path = $disk->path($transfer->path);
                }
                $payload['parts'] = $spreadsheet->export($path, $payload['format'], $payload['scopes']);
            } else {
                if (! is_file($path)) {
                    if ($spreadsheet) {
                        $spreadsheet->export($path, $payload['format'], $payload['scopes']);
                    } else {
                        $packages->export($path, $payload['scopes']);
                    }
                }
                $payload['download'] = ['bytes' => filesize($path), 'sha256' => hash_file('sha256', $path)];
            }
            DB::table('product_transfer_rows')->where('id', $metadata->id)
                ->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        } elseif ($spreadsheet) {
            $spreadsheet->import($path, $payload['format'], $payload['with_product_media'] ?? true, $payload['scopes'] ?? []);
        } else {
            $packages->import($path, $payload['scopes']);
        }
        $transfer->update(['status' => 'completed']);
        if ($transfer->direction === 'import') {
            $disk->delete($transfer->path);
        }
    }

    private function queue(User $user, string $direction, string $format, string $filename, string $path, int $limit = ProductTransfer::MAX_ROWS, int $afterProductId = 0): ProductTransfer
    {
        return DB::transaction(function () use ($user, $direction, $format, $filename, $path, $limit, $afterProductId): ProductTransfer {
            $transfer = ProductTransfer::query()->create([
                'user_id' => $user->id,
                'direction' => $direction,
                'format' => $format,
                'filename' => $filename,
                'path' => $path,
                'row_limit' => $limit,
                'after_product_id' => $afterProductId,
            ]);

            Bus::dispatch((new ProcessProductTransfer($transfer->id))->afterCommit());

            return $transfer;
        });
    }

    public function import(ProductTransfer $transfer): void
    {
        app(ProductImportPipeline::class)->advance($transfer);
    }

    public function export(ProductTransfer $transfer): bool
    {
        return app(ProductExportPipeline::class)->advance($transfer);
    }

    public function resumeExport(ProductTransfer $transfer): void
    {
        Cache::store(config('queue.catalog_lock_store'))
            ->lock('product-transfer:'.$transfer->id, 150)->block(1, function () use ($transfer): void {
                DB::transaction(function () use ($transfer): void {
                    $locked = ProductTransfer::query()->where('direction', 'export')->lockForUpdate()->findOrFail($transfer->id);
                    if (in_array($locked->status, ['completed', 'cancelled', 'cancelling'], true)) {
                        return;
                    }
                    $locked->update(['status' => 'pending', 'failure_message' => null]);
                    Bus::dispatch((new ProcessProductTransfer($locked->id))->afterCommit());
                });
            });
    }

    /** @return list<array{filename: string, rows: int, bytes: int, sha256: string}> */
    public function exportParts(ProductTransfer $transfer): array
    {
        return app(ProductExportPipeline::class)->parts($transfer);
    }

    public function downloadableExport(string $filename, bool $verify = false): ?string
    {
        $transfer = ProductTransfer::query()->where('direction', 'export')->where('status', 'completed')
            ->whereIn('filename', [$filename, ...$this->exportParentFilenames($filename)])->first();
        $path = $this->privateFile('export', $filename);
        if (! $transfer || ! $path) {
            return null;
        }
        $parts = $this->exportParts($transfer);
        $part = collect($parts)->firstWhere('filename', $filename);
        if ($filename === $transfer->filename && $part === null) {
            $payload = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->value('payload');
            $part = $payload ? json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['download'] ?? null : null;
        }
        if ($filename !== $transfer->filename && $part === null) {
            return null;
        }
        if ($part && (filesize($path) !== $part['bytes'] || ($verify && hash_file('sha256', $path) !== $part['sha256']))) {
            return null;
        }

        return $path;
    }

    /** @return list<string> */
    public function exportParentFilenames(string $filename): array
    {
        if (preg_match('/^(kategoriler|products|urunler|medya|ayarlar)_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-\d{6})(?:_\d{3,5})?\.(xlsx|csv)$/D', $filename, $matches)) {
            $suffix = $matches[2].'.'.$matches[3];

            return $matches[1] === 'products' ? ['products_'.$suffix, 'katalog_'.$suffix] : ['katalog_'.$suffix];
        }

        return [preg_replace('/_[0-9]{3,5}\.(xlsx|csv)$/', '.zip', $filename)];
    }
}
