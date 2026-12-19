<?php

namespace App\Services;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class CatalogTotalCache
{
    /** @param list<int> $ids
     * @param Closure():int $count */
    public function remember(array $ids, string $search, Closure $count): int
    {
        $key = hash('sha256', implode(',', $ids).'|'.$search);
        // 0 elle geçersiz kılma, 1 genel toplam, 2–65 arama, 66–81 bağlantı sayaçları.
        $slot = $search === '' ? 1 : 2 + hexdec(substr($key, 0, 2)) % 64;
        $entry = DB::table('catalog_totals')->where('id', $slot);
        $revision = DB::table('catalog_totals')
            ->where('id', 0)->orWhereBetween('id', [66, 81])
            ->selectRaw('CASE WHEN COUNT(*) = 17 THEN CAST(SUM(revision) AS UNSIGNED) END');
        $read = (clone $entry)->select('*')->selectSub($revision, 'current_revision');
        $row = $read->first();
        try {
            $healthy = Cache::remember('catalog-trigger-health:'.DB::getDatabaseName(), 30, function (): bool {
                return DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', DB::getDatabaseName())
                    ->whereIn('TRIGGER_NAME', [
                        'catalog_parallel_category_product_INSERT', 'catalog_parallel_category_product_UPDATE', 'catalog_parallel_category_product_DELETE',
                        'catalog_parallel_products_UPDATE', 'catalog_parallel_products_DELETE', 'catalog_parallel_categories_DELETE',
                    ])->count() === 6;
            });
        } catch (QueryException|\RuntimeException $exception) {
            Log::warning('Katalog sayaç desteği doğrulanamadı; gerçek sayım kullanılıyor.', ['exception_type' => $exception::class]);
            $healthy = false;
        }
        if (! $healthy || ! $row || $row->current_revision === null) {
            return $count();
        }
        if ($this->valid($row, $key)) {
            return (int) $row->total;
        }

        return DB::transaction(function () use ($entry, $read, $key, $count): int {
            $row = $read->lockForUpdate()->first();
            if ($this->valid($row, $key)) {
                return (int) $row->total;
            }
            $total = $count();
            $entry->update(['revision' => $row->current_revision, 'visibility' => $key, 'total' => $total, 'expires_at' => now()->addMinutes(5)]);

            return $total;
        });
    }

    private function valid(object $row, string $key): bool
    {
        return $row->total !== null && $row->revision === $row->current_revision && $row->visibility === $key && $row->expires_at > now()->toDateTimeString();
    }
}
