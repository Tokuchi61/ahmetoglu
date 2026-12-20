<?php

namespace App\Services;

use App\Models\ProductTransfer;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class DataFileBrowser
{
    public function cancelTransfer(string $direction, int $id): void
    {
        $transfer = ProductTransfer::query()->where('direction', $direction)->findOrFail($id);
        if (! $transfer->isRunning()) {
            return;
        }
        if (! Storage::disk('local')->put('transfer-cancellations/'.$id.'.json', json_encode(['requested_at' => now()->toIso8601String()], JSON_THROW_ON_ERROR))) {
            throw new RuntimeException('İptal isteği kaydedilemedi.');
        }
        ProductTransfer::query()->whereKey($id)->whereIn('status', ['pending', 'running'])
            ->update(['status' => $transfer->status === 'pending' ? 'cancelled' : 'cancelling']);
        DB::table('product_transfer_media')->where('transfer_id', $id)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    public function __construct(private readonly ProductTransferService $transfers, private readonly BackupHistory $backups) {}

    /** @return array<string, array<string, mixed>> */
    public function records(string $tab): array
    {
        $files = $this->transfers->files($tab);
        if ($tab === 'backup') {
            return $this->backupRecords($files);
        }
        $downloadable = [];
        if ($tab === 'export') {
            $parents = array_merge(...array_map($this->transfers->exportParentFilenames(...), array_keys($files)));
            $completed = DB::table('product_transfers as transfers')
                ->leftJoin('product_transfer_rows as metadata', fn (JoinClause $join): JoinClause => $join->on('metadata.transfer_id', '=', 'transfers.id')->where('metadata.row_number', 0))
                ->where('transfers.direction', 'export')->where('transfers.status', 'completed')
                ->whereIn('transfers.filename', array_unique([...array_keys($files), ...$parents]))
                ->get(['transfers.filename', 'metadata.payload']);
            foreach ($completed as $transfer) {
                $downloadable[$transfer->filename] = true;
                $manifest = $transfer->payload ? json_decode($transfer->payload, true, flags: JSON_THROW_ON_ERROR) : [];
                foreach ($manifest['parts'] ?? [] as $part) {
                    $downloadable[$part['filename']] = true;
                }
            }
        }

        return array_map(fn (string $file): array => [
            'filename' => $file,
            'format' => strtoupper(pathinfo($file, PATHINFO_EXTENSION)),
            'downloadable' => isset($downloadable[$file]),
            'deletable' => true,
        ], $files);
    }

    private function backupRecords(array $files): array
    {
        $history = $this->backups->all();
        $hasRunning = collect($history)->contains('status', 'running');
        $workerActive = $hasRunning && $this->backups->exclusive(fn (): bool => false) === null;
        $records = [];
        foreach (array_unique([...array_keys($files), ...array_keys($history)]) as $filename) {
            $backup = $history[$filename] ?? null;
            $path = isset($files[$filename]) ? $this->transfers->privateFile('backup', $filename) : null;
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

    /** @return array<string, mixed> */
    public function history(string $tab, ?int $selectedId, int $requestedPage): array
    {
        $query = ProductTransfer::query()->where('direction', $tab)->latest('id');
        $history = (clone $query)->limit(50)->get(['id', 'filename', 'created_at']);
        $selected = $selectedId ?? $history->first()?->id;
        $transfer = $selected ? $query->whereKey($selected)->first() : null;
        $errors = array_merge($transfer?->row_errors ?? [], $transfer?->media_errors ?? []);
        $pageCount = max(1, (int) ceil(count($errors) / 25));
        $page = max(1, min($requestedPage, $pageCount));

        return [
            'tab' => $tab,
            'history' => $history,
            'transfer' => $transfer,
            'errors' => new LengthAwarePaginator(array_slice($errors, ($page - 1) * 25, 25), count($errors), 25, $page, ['pageName' => 'transferErrors']),
            'canDownload' => $tab === 'export' && $transfer?->status === 'completed'
                && $this->transfers->privateFile('export', $transfer->filename) !== null,
            'parts' => $tab === 'export' && $transfer?->status === 'completed' ? $this->transfers->exportParts($transfer) : [],
        ];
    }

    public function deleteFile(string $tab, string $filename): void
    {
        if (! isset($this->records($tab)[$filename])) {
            throw new RuntimeException('Dosya listede bulunamadı.');
        }
        if ($tab === 'backup') {
            $this->backups->delete($filename);

            return;
        }

        if (ProductTransfer::query()->where('direction', $tab)->whereIn('filename', [$filename, ...$this->transfers->exportParentFilenames($filename)])
            ->whereIn('status', ['pending', 'running'])->exists()) {
            throw new RuntimeException('Bekleyen veya çalışan aktarımın dosyası silinemez.');
        }
        if (! Storage::disk('local')->delete($tab.'/'.$filename)) {
            throw new RuntimeException('Dosya silinemedi.');
        }
    }

    public function deleteTransfer(string $direction, int $id): void
    {
        Cache::store(config('queue.catalog_lock_store'))->lock('product-transfer:'.$id, 150)->block(1, function () use ($direction, $id): void {
            DB::transaction(function () use ($direction, $id): void {
                $transfer = ProductTransfer::query()->where('direction', $direction)->lockForUpdate()->findOrFail($id);
                if ($transfer->isRunning() || $transfer->status === 'cancelling') {
                    throw new RuntimeException('Bekleyen veya çalışan aktarım silinemez.');
                }
                $disk = Storage::disk('local');
                if ($direction === 'export') {
                    $files = array_unique([$transfer->filename, ...array_column($this->transfers->exportParts($transfer), 'filename')]);
                    foreach ($files as $file) {
                        if ($this->transfers->privateFile('export', $file) && ! $disk->delete('export/'.$file)) {
                            throw new RuntimeException('Aktarımın çıktı dosyası silinemedi.');
                        }
                    }
                    if (! $disk->deleteDirectory('export/.processing/transfer-'.$id)) {
                        throw new RuntimeException('Aktarımın çalışma klasörü silinemedi.');
                    }
                } elseif (preg_match('~^import/\.processing/[a-f0-9-]+\.(?:xlsx|csv|zip)$~D', $transfer->path)
                    && ! $disk->delete($transfer->path)) {
                    throw new RuntimeException('Aktarımın çalışma kopyası silinemedi.');
                }
                $transfer->delete();
            });
        });
    }
}
