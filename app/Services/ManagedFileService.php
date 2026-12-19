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
        $fingerprint = hash('sha256', $disk.'|'.$path);
        DB::table('content_file_cleanups')->insertOrIgnore([
            'disk' => $disk, 'path' => $path, 'fingerprint' => $fingerprint,
            'available_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::afterCommit(function () use ($fingerprint): void {
            try {
                $this->process($fingerprint);
            } catch (Throwable $error) {
                Log::warning('İçerik dosyası temizliği beklemeye alındı.', ['fingerprint' => $fingerprint, 'exception_type' => $error::class]);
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

    public function process(string $fingerprint): void
    {
        DB::transaction(function () use ($fingerprint): void {
            $task = DB::table('content_file_cleanups')->where('fingerprint', $fingerprint)->lockForUpdate()->first();
            if (! $task || $task->available_at > now()->toDateTimeString()) {
                return;
            }
            try {
                if (! $this->isReferenced($task->disk, $task->path)) {
                    $disk = Storage::disk($task->disk);
                    if ($disk->exists($task->path) && ! $disk->delete($task->path)) {
                        throw new RuntimeException('Dosya silme işlemi başarısız.');
                    }
                }
                DB::table('content_file_cleanups')->where('id', $task->id)->delete();
            } catch (Throwable $error) {
                DB::table('content_file_cleanups')->where('id', $task->id)->update([
                    'attempts' => $task->attempts + 1, 'available_at' => now()->addMinutes(min(1440, 5 * (2 ** min(8, $task->attempts)))),
                    'updated_at' => now(),
                ]);
                Log::warning('İçerik dosyası temizliği yeniden denenecek.', ['fingerprint' => $fingerprint, 'exception_type' => $error::class]);
            }
        });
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

    public function retry(int $limit = 100): int
    {
        $keys = DB::table('content_file_cleanups')->where('available_at', '<=', now())->orderBy('id')->limit($limit)->pluck('fingerprint');
        foreach ($keys as $key) {
            $this->process($key);
        }

        return $keys->count();
    }
}
