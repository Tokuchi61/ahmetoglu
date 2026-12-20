<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class CatalogTotalCache
{
    /** @param list<int> $ids */
    public function remember(array $ids, string $search, callable $count): int
    {
        if ($search !== '' || DB::transactionLevel() > 0) {
            return $count();
        }
        try {
            $revision = Cache::get($this->revisionKey(), 'initial');
            $signature = hash('sha256', $revision.'|'.json_encode($ids));
            $key = 'product-total:'.DB::getDatabaseName();
            $entry = Cache::remember($key, 60, fn (): array => ['signature' => $signature, 'total' => $count()]);
            if ($entry['signature'] !== $signature) {
                $entry = ['signature' => $signature, 'total' => $count()];
                Cache::put($key, $entry, 60);
            }

            return (int) $entry['total'];
        } catch (Throwable) {
            return $count();
        }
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
