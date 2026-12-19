<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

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
        if (! $row || $row->current_revision === null) {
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
