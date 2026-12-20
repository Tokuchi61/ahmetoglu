<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** @phpstan-type BackupRecord array{id: string, filename: string, scopes: list<string>, user_id: ?int, requested_at: string, started_at: ?string, finished_at: ?string, bytes: ?int, checksum: ?string, status: string, logs: list<array{at: string, message: string}>} */
final class BackupHistory
{
    private const DIRECTORY = 'backup/.history';

    public function cancel(string $filename): void
    {
        $record = $this->all()[$filename] ?? null;
        if (! $record || ! in_array($record['status'], ['pending', 'running'], true)) {
            return;
        }
        if (! Storage::disk('local')->put(self::DIRECTORY.'/'.$record['id'].'.cancel', now()->toIso8601String())) {
            throw new RuntimeException('Yedek iptal isteği kaydedilemedi.');
        }
    }

    /** @param list<string> $scopes
     * @return BackupRecord */
    public function register(array $scopes, string $name, ?int $userId): array
    {
        $id = (string) Str::uuid();
        $record = [
            'id' => $id,
            'filename' => now('Europe/Istanbul')->format('Y-m-d_H-i-s').'_'.(Str::slug($name) ?: 'yedek').'_'.substr($id, 0, 8).'.zip',
            'scopes' => array_values(array_unique($scopes)),
            'user_id' => $userId,
            'requested_at' => now()->toIso8601String(),
            'started_at' => null,
            'finished_at' => null,
            'bytes' => null,
            'checksum' => null,
            'logs' => [],
        ];

        return $this->record($record, 'pending', 'Yedek isteği kaydedildi.');
    }

    /** @return BackupRecord|null */
    public function find(string $id): ?array
    {
        if (! Str::isUuid($id)) {
            return null;
        }

        return $this->read(self::DIRECTORY.'/'.$id.'.json');
    }

    /** @return array<string, BackupRecord> */
    public function all(): array
    {
        $disk = Storage::disk('local');
        $records = [];
        foreach ($disk->files(self::DIRECTORY) as $path) {
            if (str_ends_with($path, '.json') && ($record = $this->read($path))) {
                $records[$record['filename']] = $record;
            }
        }

        return $records;
    }

    /** @param array<string, mixed> $backup
     * @param array{started_at?: string, finished_at?: string, bytes?: int, checksum?: string} $attributes
     * @return BackupRecord */
    public function record(array $backup, string $status, string $message, array $attributes = []): array
    {
        if (Storage::disk('local')->exists(self::DIRECTORY.'/'.$backup['id'].'.cancel')) {
            throw new RuntimeException('Yedekleme kullanıcı tarafından iptal edildi.');
        }
        $backup = array_replace($backup, $attributes, ['status' => $status]);
        $backup['logs'][] = ['at' => now()->toIso8601String(), 'message' => $message];
        $disk = Storage::disk('local');
        $path = self::DIRECTORY.'/'.$backup['id'].'.json';
        $temporary = $path.'.'.Str::random(12).'.tmp';
        if (! $disk->put($temporary, json_encode($backup, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'private') || ! $disk->move($temporary, $path)) {
            $disk->delete($temporary);
            throw new RuntimeException('Yedek işlem günlüğü kaydedilemedi.');
        }

        return $backup;
    }

    public function exclusive(Closure $callback): mixed
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::DIRECTORY);
        $handle = fopen($disk->path(self::DIRECTORY.'/.worker.lock'), 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Yedek çalışma kilidi açılamadı.');
        }

        try {
            return flock($handle, LOCK_EX | LOCK_NB) ? $callback() : null;
        } finally {
            fclose($handle);
        }
    }

    public function delete(string $filename): void
    {
        if (strpbrk($filename, "/\\:\0") !== false || ! str_ends_with(strtolower($filename), '.zip')) {
            throw new RuntimeException('Yedek dosya adı geçersiz.');
        }
        $deleted = $this->exclusive(function () use ($filename): bool {
            $record = $this->all()[$filename] ?? null;
            if (in_array($record['status'] ?? null, ['pending', 'running'], true)) {
                throw new RuntimeException('Bekleyen veya çalışan yedek silinemez.');
            }
            $disk = Storage::disk('local');
            if (! $disk->delete('backup/'.$filename)
                || ($record && ! $disk->delete(self::DIRECTORY.'/'.$record['id'].'.json'))) {
                throw new RuntimeException('Yedek dosyası veya geçmiş kaydı silinemedi.');
            }

            return true;
        });
        if ($deleted === null) {
            throw new RuntimeException('Yedekleme çalışırken dosya silinemez.');
        }
    }

    /** @return BackupRecord|null */
    private function read(string $path): ?array
    {
        $contents = Storage::disk('local')->get($path);
        $record = is_string($contents) ? json_decode($contents, true) : null;
        if (is_array($record) && Str::isUuid($record['id'] ?? '') && Storage::disk('local')->exists(self::DIRECTORY.'/'.$record['id'].'.cancel')) {
            $record['status'] = 'cancelled';
        }

        return is_array($record) && Str::isUuid($record['id'] ?? '') && is_string($record['filename'] ?? null) ? $record : null;
    }
}
