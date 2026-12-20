<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class ManagedFileService
{
    public function defer(string $disk, string $path): void
    {
        if (! $this->isAllowed($disk, $path)) {
            return;
        }
        $lifecycle = app(MediaLifecycleService::class);
        $intent = $lifecycle->trackManaged($disk, $path, 'delete');
        DB::afterCommit(fn () => $lifecycle->reconcile($intent));
    }

    public function isAllowed(string $disk, string $path): bool
    {
        return app(MediaLifecycleService::class)->isAllowedManagedPath($disk, $path);
    }

    /** @param array<string,mixed> $before
     * @param array<string,mixed> $after */
    public function changedSettings(array $before, array $after): void
    {
        foreach (array_diff(Arr::flatten($before), Arr::flatten($after)) as $path) {
            if (is_string($path)) {
                $this->defer('public', $path);
            }
        }
    }

    public function isReferenced(string $disk, string $path): bool
    {
        return app(MediaLifecycleService::class)->isReferenced($disk, $path);
    }
}
