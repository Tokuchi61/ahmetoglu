<?php

namespace App\Jobs;

use App\Models\ProductTransfer;
use App\Models\User;
use App\Services\ProductTransferService;
use DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessProductTransfer implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $maxExceptions = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    public function __construct(public int $transferId)
    {
        $this->onConnection('product-transfers')->onQueue('product-transfers');
    }

    public function handle(ProductTransferService $transfers): void
    {
        $executionLock = Cache::store(config('queue.catalog_lock_store'))->lock('product-transfer:'.$this->transferId, 150);
        if (! $executionLock->get()) {
            $this->release(15);

            return;
        }
        $guard = Auth::guard('web');
        $previousUser = $guard->user();
        $previousLocale = app()->getLocale();

        try {
            $transfer = ProductTransfer::query()->find($this->transferId);
            if ($transfer?->cancellationRequested()) {
                $transfer->update(['status' => 'cancelled']);

                return;
            }
            if (! $transfer?->isRunning()) {
                return;
            }
            $transfer->update(['status' => 'running']);
            $user = User::query()->find($transfer->user_id);
            if (! $user?->hasRole(User::SUPER_ADMIN, 'web')) {
                throw new DomainException('Bu işlem için Süper Yönetici yetkisi gerekiyor.');
            }

            $guard->setUser($user);
            app()->setLocale('tr');
            if (in_array($transfer->format, ['zip', 'data'], true)) {
                try {
                    $transfers->processPackage($transfer);
                } catch (\RuntimeException $error) {
                    throw new DomainException($error instanceof QueryException
                        ? 'Paket verileri hedef kayıtlarla çakışıyor veya veritabanına yazılamadı.'
                        : $error->getMessage(), previous: $error);
                }
            } elseif ($transfer->direction === 'import') {
                Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 180)->block(15, function () use ($transfer, $transfers): void {
                    $transfer->refresh();
                    if ($transfer->isRunning()) {
                        $transfers->import($transfer);
                    }
                });
            } else {
                if ($transfers->export($transfer)) {
                    $transfer->update(['status' => 'completed']);
                    Storage::disk('local')->deleteDirectory('export/.processing/transfer-'.$transfer->id);
                }
            }
        } catch (DomainException $exception) {
            $transfer->update(['status' => 'failed', 'failure_message' => $exception->getMessage()]);
        } finally {
            if (isset($transfer) && $transfer->cancellationRequested()) {
                $transfer->update(['status' => 'cancelled', 'failure_message' => null]);
                DB::table('product_transfer_media')->where('transfer_id', $transfer->id)->where('status', 'pending')
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
            }
            app()->setLocale($previousLocale);
            if ($previousUser) {
                $guard->setUser($previousUser);
            } else {
                $guard->forgetUser();
            }
            $executionLock->release();
            gc_collect_cycles();
            gc_mem_caches();
        }
    }

    public function failed(?Throwable $exception): void
    {
        $transfer = ProductTransfer::query()->find($this->transferId);
        if ($transfer?->cancellationRequested()) {
            $transfer->update(['status' => 'cancelled', 'failure_message' => null]);

            return;
        }
        if ($transfer?->isRunning()) {
            $transfer->update([
                'status' => 'failed',
                'failure_message' => 'İşlem tamamlanamadı. Dosyanın biçimini kontrol edip yeniden deneyin.',
            ]);
            $this->cleanWorkingFile($transfer);
        }
    }

    private function cleanWorkingFile(ProductTransfer $transfer): void
    {
        if ($transfer->direction === 'import') {
            return;
        }
        Storage::disk('local')->delete('export/.processing/'.$transfer->filename);
    }
}
