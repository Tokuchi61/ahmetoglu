<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ManagedFileService
{
    public function defer(string $disk, string $path): void
    {
        $prefix = $disk === 'local' ? 'catalog-pdfs' : '(?:catalog-covers|reference-logos|site-branding|seo)';
        if (! in_array($disk, ['local', 'public'], true) || ! preg_match('~^'.$prefix.'/[^/\\\\\x00-\x1F]+$~D', $path) || str_contains($path, '..')) {
            return;
        }
        DB::afterCommit(function () use ($disk, $path): void {
            try {
                if (! $this->isReferenced($disk, $path)) {
                    $storage = Storage::disk($disk);
                    if ($storage->exists($path) && ! $storage->delete($path)) {
                        throw new RuntimeException('Dosya silme işlemi başarısız.');
                    }
                }
            } catch (Throwable $error) {
                Log::warning('Kullanılmayan içerik dosyası silinemedi.', ['disk' => $disk, 'path' => $path, 'exception_type' => $error::class]);
            }
        });
    }

    /** @param array<string,mixed> $before
     * @param array<string,mixed> $after */
    public function changedSettings(array $before, array $after): void
    {
        foreach (array_diff(Arr::flatten($before), Arr::flatten($after)) as $path) {
            if (is_string($path)) {
                $this->defer('public', $path);
            }
        }
    }

    public function isReferenced(string $disk, string $path): bool
    {
        if ($disk === 'local') {
            return DB::table('catalogs')->where('upload_path', $path)->exists();
        }
        if (DB::table('catalogs')->where('cover_path', $path)->exists() || DB::table('references')->where('logo', $path)->exists()) {
            return true;
        }
        foreach (DB::table('settings')->whereIn('group', ['branding', 'seo'])->pluck('payload') as $payload) {
            $value = json_decode($payload, true);
            if (in_array($path, Arr::flatten(is_array($value) ? $value : [$value]), true)) {
                return true;
            }
        }

        return false;
    }
}
