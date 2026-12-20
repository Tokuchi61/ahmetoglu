<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class ProductTotalCache
{
    private const SEARCH_SLOTS = 32;

    /** @param list<int> $ids */
    public function remember(array $ids, string $search, callable $count): int
    {
        if (DB::transactionLevel() > 0) {
            return $count();
        }

        $database = DB::getDatabaseName();
        $scope = hash('sha256', serialize([$ids, $search]));
        $key = 'product-total:'.$database;
        if ($search !== '') {
            $key .= ':search:'.(hexdec(substr($scope, 0, 2)) % self::SEARCH_SLOTS);
        }
        $revisionKey = $this->revisionKey();
        try {
            $state = Cache::many([$revisionKey, $key]);
        } catch (Throwable) {
            return $count();
        }

        $signature = hash('sha256', ($state[$revisionKey] ?? 'initial').'|'.$scope);
        $entry = $state[$key] ?? null;
        if (($entry['signature'] ?? null) === $signature) {
            return (int) $entry['total'];
        }

        $total = $count();
        try {
            Cache::put($key, ['signature' => $signature, 'total' => $total], $search === '' ? 60 : 30);
        } catch (Throwable) {
            return $total;
        }

        return $total;
    }

    public function invalidate(): void
    {
        DB::afterCommit(function (): void {
            try {
                Cache::put($this->revisionKey(), (string) Str::uuid(), 120);
            } catch (Throwable) {
                return;
            }
        });
    }

    private function revisionKey(): string
    {
        return 'product-total-revision:'.DB::getDatabaseName();
    }
}
