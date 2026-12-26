<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class DataFileBrowser
{
    public function __construct(private readonly BackupHistory $backups) {}

    /** @return array<string, array<string, mixed>> */
    public function records(string $directory = 'backup'): array
    {
        if ($directory !== 'backup') {
            throw new RuntimeException('Yalnızca yedek dosyaları listelenebilir.');
        }
        $files = collect(Storage::disk('local')->files('backup'))
            ->filter(fn (string $path): bool => str_ends_with(strtolower($path), '.zip') && $this->privateFile('backup', basename($path)) !== null)
            ->mapWithKeys(fn (string $path): array => [basename($path) => basename($path)])->all();

        return $this->backupRecords($files);
    }

    public function privateFile(string $directory, string $filename): ?string
    {
        if (! in_array($directory, ['backup'], true)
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

    private function backupRecords(array $files): array
    {
        $history = $this->backups->all();
        $hasRunning = collect($history)->contains('status', 'running');
        $workerActive = $hasRunning && $this->backups->exclusive(fn (): bool => false) === null;
        $records = [];
        foreach (array_unique([...array_keys($files), ...array_keys($history)]) as $filename) {
            $backup = $history[$filename] ?? null;
            $path = isset($files[$filename]) ? $this->privateFile('backup', $filename) : null;
            $downloadable = $backup && $backup['status'] === 'completed' && $path && filesize($path) === $backup['bytes'];
            $status = match ($backup['status'] ?? null) {
                'pending' => Carbon::parse($backup['requested_at'])->addDay()->isPast() ? 'Kesildi' : 'Bekliyor',
                'running' => $workerActive ? 'Çalışıyor' : 'Kesildi',
                'completed' => $downloadable ? 'Doğrulandı' : 'Dosya eksik veya boyutu farklı',
                'interrupted' => 'Kesildi',
                'failed' => 'Başarısız',
                'cancelled' => 'İptal edildi',
                default => 'Önceki arşiv',
            };
            $logs = $backup['logs'] ?? [];
            $records[$filename] = [
                'filename' => $filename, 'format' => 'ZIP', 'downloadable' => (bool) $downloadable, 'status' => $status,
                'bytes' => $backup['bytes'] ?? ($path ? filesize($path) : null),
                'deletable' => ! in_array($backup['status'] ?? null, ['pending', 'running'], true),
                'cancellable' => in_array($backup['status'] ?? null, ['pending', 'running'], true),
                'requested_at' => $backup['requested_at'] ?? ($path ? Carbon::createFromTimestamp(filemtime($path))->toIso8601String() : null),
                'finished_at' => $backup['finished_at'] ?? null,
                'message' => $status === 'Kesildi' ? 'İşlem doğrulanmış bir yedek yayımlamadan durdu.' : (end($logs)['message'] ?? null),
                'details' => implode("\n", array_column($logs, 'message')),
            ];
        }
        krsort($records);

        return $records;
    }

    public function deleteFile(string $directory, string $filename): void
    {
        if (! isset($this->records($directory)[$filename])) {
            throw new RuntimeException('Dosya listede bulunamadı.');
        }
        $this->backups->delete($filename);
    }
}
