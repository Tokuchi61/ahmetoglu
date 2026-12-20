<?php

namespace App\Services;

use App\Media\CatalogPathGenerator;
use App\Models\CatalogMedia;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;
use Throwable;

final class MediaLifecycleService
{
    public function intentPath(Media $media, string $operation): string
    {
        if (! Str::isUuid($media->uuid) || ! in_array($operation, ['upload', 'delete'], true)) {
            throw new RuntimeException('Medya işlem kimliği geçersiz.');
        }

        return 'media-lifecycle/'.$media->uuid.'-'.$operation.'.json';
    }

    public function track(Media $media, string $operation): string
    {
        $path = $this->intentPath($media, $operation);
        $data = ['operation' => $operation, 'connection' => $media->getConnection()->getName(),
            'media' => $media->only(['id', 'uuid', 'model_type', 'model_id', 'disk', 'conversions_disk', 'file_name'])];
        $directory = $media->getCustomProperty(CatalogPathGenerator::DIRECTORY_PROPERTY);
        if ($directory !== null) {
            $data['media']['custom_properties'] = json_encode([CatalogPathGenerator::DIRECTORY_PROPERTY => $directory], JSON_THROW_ON_ERROR);
        }
        $this->writeIntent($path, $data);

        return $path;
    }

    /** @param array<string,mixed> $data */
    private function writeIntent(string $path, array $data): void
    {
        $disk = Storage::disk('local');
        $temporary = $path.'.'.Str::uuid().'.tmp';
        if (! $disk->put($temporary, json_encode($data, JSON_THROW_ON_ERROR)) || ! $disk->move($temporary, $path)) {
            throw new RuntimeException('Medya işlem günlüğü yazılamadı; işlem durduruldu.');
        }
    }

    public function trackManaged(string $disk, string $file, string $operation): string
    {
        if (! $this->isAllowedManagedPath($disk, $file) || ! in_array($operation, ['upload', 'delete'], true)) {
            throw new RuntimeException('Yönetilen dosyanın konumu geçersiz.');
        }
        $path = 'media-lifecycle/managed-'.Str::uuid().'-'.$operation.'.json';
        $this->writeIntent($path, ['operation' => $operation, 'managed' => ['disk' => $disk, 'file' => $file]]);

        return $path;
    }

    public function isAllowedManagedPath(string $disk, string $path): bool
    {
        $prefix = $disk === 'local' ? 'catalog-pdfs' : '(?:catalog-covers|reference-logos|site-branding|seo)';

        return in_array($disk, ['local', 'public'], true) && preg_match('~^'.$prefix.'/[^/\\\\\x00-\x1F]+$~D', $path) === 1 && ! str_contains($path, '..');
    }

    public function isReferenced(string $disk, string $path, bool $lock = false): bool
    {
        $catalogs = DB::table('catalogs');
        $references = DB::table('references');
        $settings = DB::table('settings')->whereIn('group', ['branding', 'seo']);
        if ($lock) {
            $catalogs->lockForUpdate();
            $references->lockForUpdate();
            $settings->lockForUpdate();
        }
        if ($disk === 'local') {
            return $catalogs->where('upload_path', $path)->exists();
        }
        if ($catalogs->where('cover_path', $path)->exists() || $references->where('logo', $path)->exists()) {
            return true;
        }
        foreach ($settings->pluck('payload') as $payload) {
            $value = json_decode($payload, true);
            if (in_array($path, Arr::flatten(is_array($value) ? $value : [$value]), true)) {
                return true;
            }
        }

        return false;
    }

    public function uploaded(Media $media): void
    {
        $path = $this->intentPath($media, 'upload');
        $media->getConnection()->afterCommit(fn () => $this->reconcile($path));
    }

    public function reconcile(string $path, bool $afterRollback = false): bool
    {
        if (! preg_match('~^media-lifecycle/(?:managed-)?[a-fA-F0-9-]{36}-(?:upload|delete)\.json$~D', $path)) {
            return false;
        }
        try {
            return (bool) Cache::store(config('queue.catalog_lock_store'))->lock('media-lifecycle:'.basename($path), 150)->get(function () use ($path, $afterRollback): bool {
                $journal = Storage::disk('local');
                if (! $journal->exists($path)) {
                    return true;
                }
                $data = json_decode($journal->get($path), true, 32, JSON_THROW_ON_ERROR);
                if (str_starts_with(basename($path), 'managed-')) {
                    $disk = $data['managed']['disk'];
                    $file = $data['managed']['file'];
                    if (! $this->isAllowedManagedPath($disk, $file)) {
                        throw new RuntimeException('Yönetilen dosya günlüğü geçersiz.');
                    }
                    $reconcile = function () use ($disk, $file, $journal, $path): bool {
                        if (! $this->isReferenced($disk, $file, lock: true) && Storage::disk($disk)->exists($file)) {
                            app(CatalogIdentityService::class)->checksum($disk, $file);
                            if (! Storage::disk($disk)->delete($file)) {
                                throw new RuntimeException('Yönetilen dosya silinemedi.');
                            }
                        }

                        return $journal->delete($path);
                    };

                    return $afterRollback ? $reconcile() : DB::transaction($reconcile);
                }
                $media = new CatalogMedia;
                $media->setRawAttributes($data['media']);
                if ($this->intentPath($media, $data['operation']) !== $path || (int) $media->id < 1 || (int) $media->model_id < 1
                    || ! in_array($data['connection'], array_keys(config('database.connections')), true)
                    || basename(str_replace('\\', '/', $media->file_name)) !== $media->file_name) {
                    throw new RuntimeException('Medya işlem günlüğü geçersiz.');
                }
                $reconcile = function () use ($media, $data, $journal, $path): bool {
                    $existing = DB::connection($data['connection'])->table('media')->where('id', $media->id)->lockForUpdate()->first();
                    if (! $existing) {
                        $this->removeFiles($media);
                    }
                    if (! $journal->delete($path)) {
                        throw new RuntimeException('Medya işlem günlüğü temizlenemedi.');
                    }

                    return true;
                };

                return $afterRollback ? $reconcile() : DB::connection($data['connection'])->transaction($reconcile);
            });
        } catch (Throwable $error) {
            Log::warning('Medya temizliği tamamlanamadı; işlem günlüğü yeniden deneme için korundu.', [
                'intent' => basename($path), 'exception_type' => $error::class,
            ]);

            return false;
        }
    }

    private function removeFiles(Media $media): void
    {
        $directory = PathGeneratorFactory::create($media)->getPath($media);
        if (! preg_match('~^[1-9][0-9]*(?:/[1-9][0-9]*)?/$~D', $directory)) {
            throw new RuntimeException('Medya klasörü güvenli temizleme biçimine uymuyor.');
        }
        $directories = array_unique([$media->disk, $media->conversions_disk ?: $media->disk]);
        foreach ($directories as $name) {
            if (! in_array($name, ['product_images', 'category_images', 'product_documents', 'public'], true)
                || config('filesystems.disks.'.$name.'.driver') !== 'local') {
                throw new RuntimeException('Medya diski güvenli yerel temizleme için desteklenmiyor.');
            }
            if (in_array($name, ['product_images', 'category_images', 'product_documents'], true)
                && CatalogMedia::query()->inCatalogDirectory($name, $directory)->exists()) {
                continue;
            }
            $disk = Storage::disk($name);
            $root = realpath($disk->path(''));
            $folder = $disk->path(rtrim($directory, '/'));
            if (! file_exists($folder) && ! is_link($folder)) {
                continue;
            }
            $resolved = realpath($folder);
            if ($root === false || $resolved === false || is_link($folder)
                || str_replace('\\', '/', $resolved) !== rtrim(str_replace('\\', '/', $root), '/').'/'.rtrim($directory, '/')) {
                throw new RuntimeException('Medya klasörü izin verilen depolama yolunun dışında veya sembolik bağlantı.');
            }
            foreach ($disk->allFiles($directory) as $file) {
                $publicRoot = realpath(Storage::disk('public')->path(''));
                $absolute = $disk->path($file);
                if ($publicRoot !== false && str_starts_with(str_replace('\\', '/', $absolute), rtrim(str_replace('\\', '/', $publicRoot), '/').'/')) {
                    $relative = substr(str_replace('\\', '/', $absolute), strlen(str_replace('\\', '/', $publicRoot)) + 1);
                    if ($this->isReferenced('public', $relative, lock: true)) {
                        throw new RuntimeException('Medya dosyası başka bir içerik veya ayar tarafından kullanılıyor.');
                    }
                }
            }
            if (! $disk->deleteDirectory($directory)) {
                throw new RuntimeException('Medya klasörü silinemedi.');
            }
        }
    }
}
