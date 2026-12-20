<?php

namespace App\Jobs;

use App\Models\CatalogMedia;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\User;
use App\Services\CatalogIdentityService;
use App\Services\ProductImportPipeline;
use DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Throwable;

class ProcessProductMedia implements ShouldQueue
{
    use Queueable;

    public int $tries = 15;

    public int $maxExceptions = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(public int $entryId)
    {
        $this->onConnection('product-media')->onQueue('product-media');
    }

    /**
     * Execute the job.
     */
    public function handle(ProductImportPipeline $pipeline, CatalogIdentityService $identity): void
    {
        $lock = Cache::store(config('queue.catalog_lock_store'))->lock('product-media:'.$this->entryId, 150);
        if (! $lock->get()) {
            $this->release(15);

            return;
        }
        $guard = Auth::guard('web');
        $previous = $guard->user();
        try {
            $entry = DB::table('product_transfer_media')->where('id', $this->entryId)->first();
            if (! $entry || in_array($entry->status, ['failed', 'cancelled'], true)) {
                return;
            }
            if ($entry->status === 'completed') {
                $pipeline->finish($entry->transfer_id);

                return;
            }
            $transfer = ProductTransfer::query()->findOrFail($entry->transfer_id);
            if ($transfer->cancellationRequested()) {
                DB::table('product_transfer_media')->where('id', $this->entryId)->update(['status' => 'cancelled', 'updated_at' => now()]);

                return;
            }
            $user = User::query()->find($transfer->user_id);
            if (! $user?->hasRole(User::SUPER_ADMIN, 'web')) {
                throw new DomainException('Görsel dönüşümü için Süper Yönetici yetkisi gerekiyor.');
            }
            $guard->setUser($user);
            DB::transaction(function () use ($entry, $identity): void {
                $media = CatalogMedia::query()->where('uuid', $entry->media_uuid)->lockForUpdate()->first();
                $owner = Product::withTrashed()->where('uuid', $entry->product_uuid)->first();
                if (! $media || ! $owner || $media->uuid !== $entry->media_uuid
                    || $media->disk !== 'product_images' || $media->collection_name !== 'gallery'
                    || $identity->reference($owner, $media)['checksum'] !== $entry->checksum) {
                    throw new DomainException('Görsel UUID, ürün sahipliği veya dosya özeti değişmiş. Dönüşüm yapılmadı.');
                }
                DB::table('product_transfer_media')->where('id', $this->entryId)->update(['media_id' => $media->id, 'status' => 'running', 'updated_at' => now()]);
                app(FileManipulator::class)->createDerivedFiles($media, onlyMissing: true);
                $converted = $media->fresh();
                if (! $converted->hasGeneratedConversion('thumb') || ! $converted->hasGeneratedConversion('detail')
                    || $identity->reference($owner, $media)['checksum'] !== $entry->checksum) {
                    throw new DomainException('Görsel dönüşümleri tamamlanamadı veya kaynak dosya değişti.');
                }
            });
            $pipeline->mediaFinished($this->entryId);
        } finally {
            if ($previous) {
                $guard->setUser($previous);
            } else {
                $guard->forgetUser();
            }
            $lock->release();
            gc_collect_cycles();
            gc_mem_caches();
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(ProductImportPipeline::class)->mediaFinished($this->entryId, 'Görsel dönüştürülemedi. UUID ve kaynak dosyayı kontrol edip kaldığı yerden sürdürün.');
    }
}
