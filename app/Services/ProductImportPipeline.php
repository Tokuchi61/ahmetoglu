<?php

namespace App\Services;

use App\Jobs\ProcessProductMedia;
use App\Jobs\ProcessProductTransfer;
use App\Models\ProductTransfer;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductImportPipeline
{
    public const CHUNK_ROWS = 25;

    public function advance(ProductTransfer $transfer): void
    {
        if (! $transfer->prepared_at) {
            if (! app(ProductImportPreparation::class)->advance($transfer)) {
                Bus::dispatch((new ProcessProductTransfer($transfer->id))->afterCommit());

                return;
            }
        }
        $this->dispatchMedia($transfer->id);
        $rows = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('status', 'pending')
            ->orderBy('row_number')->limit(self::CHUNK_ROWS)->get();
        $pendingUuids = $rows->map(fn ($row): ?string => json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR)['product_uuid'] ?? null)->filter()->unique()->all();
        $codes = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('status', 'processed')
            ->whereIn('normalized_code', $rows->pluck('normalized_code')->filter(fn (?string $code): bool => $code !== null)->unique())
            ->whereNotNull('normalized_code')->pluck('normalized_code')->all();
        $uuids = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('status', 'processed')
            ->whereIn('payload->product_uuid', $pendingUuids)
            ->whereNotNull('payload->product_uuid')->select('payload->product_uuid as product_uuid')->pluck('product_uuid')->all();
        foreach ($rows as $row) {
            if ($transfer->cancellationRequested()) {
                return;
            }
            DB::transaction(function () use ($transfer, $row, &$codes, &$uuids): void {
                $locked = ProductTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
                if (DB::table('product_transfer_rows')->where('id', $row->id)->value('status') !== 'pending') {
                    return;
                }
                $importer = new ProductSpreadsheetImport($locked, rowId: $row->id, seenCodes: $codes, seenUuids: $uuids);
                $data = json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
                $error = $importer->processData($data);
                DB::table('product_transfer_rows')->where('id', $row->id)->update(['status' => $error === null ? 'processed' : 'error', 'updated_at' => now()]);
                $errors = $locked->row_errors ?? [];
                if ($error !== null) {
                    $errors[] = ['row' => $row->row_number, 'message' => $error];
                } elseif ($row->normalized_code !== null) {
                    $codes[] = $row->normalized_code;
                }
                if ($error === null && isset($data['product_uuid'])) {
                    $uuids[] = $data['product_uuid'];
                }
                $locked->update(['processed_rows' => $locked->processed_rows + 1, 'row_errors' => $errors]);
            });
            $this->dispatchMedia($transfer->id);
        }
        $this->finish($transfer->id);
        if ($this->hasPendingRows($transfer->id)) {
            Bus::dispatch((new ProcessProductTransfer($transfer->id))->afterCommit());
        }
    }

    public function hasPendingRows(int $transferId): bool
    {
        return DB::table('product_transfer_rows')->where('transfer_id', $transferId)->where('status', 'pending')->exists();
    }

    public function dispatchMedia(int $transferId): void
    {
        if (ProductTransfer::find($transferId)?->cancellationRequested()) {
            return;
        }
        foreach (DB::table('product_transfer_media')->where('transfer_id', $transferId)->where('status', 'pending')
            ->whereNull('dispatched_at')->pluck('id') as $id) {
            Bus::dispatch(new ProcessProductMedia($id));
            DB::table('product_transfer_media')->where('id', $id)->update(['dispatched_at' => now()]);
        }
    }

    public function resume(ProductTransfer $transfer): void
    {
        Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 180)->block(15, fn () => DB::transaction(function () use ($transfer): void {
            $locked = ProductTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if (! $locked->canResumeImport()) {
                return;
            }
            $retryRows = DB::table('product_transfer_rows')->where('transfer_id', $locked->id)->where('status', 'error')
                ->update(['status' => 'pending', 'updated_at' => now()]);
            if ($retryRows > 0) {
                $locked->processed_rows -= $retryRows;
                $locked->row_errors = [];
            }
            DB::table('product_transfer_media')->where('transfer_id', $locked->id)->where('status', '!=', 'completed')
                ->update(['status' => 'pending', 'dispatched_at' => null, 'failure_message' => null, 'updated_at' => now()]);
            $locked->update(['status' => 'pending', 'failure_message' => null, 'media_failed' => 0, 'media_errors' => []]);
            Bus::dispatch((new ProcessProductTransfer($locked->id))->afterCommit());
        }));
    }

    public function finish(int $transferId): void
    {
        DB::transaction(function () use ($transferId): void {
            $transfer = ProductTransfer::query()->lockForUpdate()->find($transferId);
            if (! $transfer || $transfer->cancellationRequested() || ! $transfer->prepared_at || $transfer->status === 'failed' || $this->hasPendingRows($transferId)
                || DB::table('product_transfer_media')->where('transfer_id', $transferId)->whereIn('status', ['pending', 'running'])->exists()) {
                return;
            }
            $failureMessage = match (true) {
                ! empty($transfer->row_errors) => 'Bazı satırlar aktarılamadı. Satır hatalarını giderip yeniden deneyin.',
                $transfer->media_failed > 0 => 'Bazı görseller dönüştürülemedi. Kaldığı yerden sürdür düğmesiyle yeniden deneyin.',
                default => null,
            };
            $transfer->update([
                'status' => $failureMessage === null ? 'completed' : 'failed',
                'failure_message' => $failureMessage,
            ]);
            if ($transfer->status === 'completed') {
                $path = $transfer->path;
                DB::afterCommit(function () use ($path): void {
                    try {
                        if (! Storage::disk('local')->delete($path)) {
                            Log::warning('Tamamlanan aktarımın çalışma dosyası silinemedi.', ['path' => $path]);
                        }
                    } catch (\Throwable $error) {
                        report($error);
                    }
                });
            }
        });
    }

    public function mediaFinished(int $entryId, ?string $error = null): void
    {
        $entry = DB::table('product_transfer_media')->where('id', $entryId)->first();
        if (! $entry) {
            return;
        }
        DB::transaction(function () use ($entry, $entryId, $error): void {
            $transfer = ProductTransfer::query()->lockForUpdate()->findOrFail($entry->transfer_id);
            if ($transfer->cancellationRequested()) {
                DB::table('product_transfer_media')->where('id', $entryId)->where('status', '!=', 'completed')
                    ->update(['status' => $error === null ? 'completed' : 'cancelled', 'updated_at' => now()]);

                return;
            }
            $current = DB::table('product_transfer_media')->where('id', $entryId)->lockForUpdate()->first();
            if (! $current || $current->status === 'completed' || ($current->status === 'failed' && $error !== null)) {
                return;
            }
            DB::table('product_transfer_media')->where('id', $entryId)->update([
                'status' => $error === null ? 'completed' : 'failed', 'failure_message' => $error, 'updated_at' => now(),
            ]);
            if ($error === null) {
                $transfer->media_processed++;
                if ($current->status === 'failed') {
                    $transfer->media_failed--;
                }
            } else {
                $transfer->media_failed++;
                $errors = $transfer->media_errors ?? [];
                $errors[] = ['row' => (int) DB::table('product_transfer_rows')->where('id', $entry->row_id)->value('row_number'), 'message' => $error];
                $transfer->media_errors = $errors;
            }
            $transfer->save();
        });
        $this->finish($entry->transfer_id);
    }
}
