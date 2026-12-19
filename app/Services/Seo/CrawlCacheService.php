<?php

namespace App\Services\Seo;

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class CrawlCacheService
{
    public function key(string $name): string
    {
        $settings = app(SeoSettings::class)->toArray();
        $general = app(GeneralSettings::class);

        return 'seo:'.$name.':'.hash('sha256', serialize([
            DB::getDatabaseName(), url('/'), $settings, $general->site_name, $general->company_description,
            $general->maintenance_mode, Cache::many(array_map(fn (int $slot): string => $this->revisionKey($slot), range(0, 16))),
        ]));
    }

    public function remember(string $name, Closure $build): mixed
    {
        return Cache::remember($this->key($name), 300, $build);
    }

    public function invalidate(int $slot = 0): void
    {
        $this->setRevision($slot);
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => $this->setRevision($slot));
        }
    }

    private function revisionKey(int $slot): string
    {
        return 'seo:revision:'.DB::getDatabaseName().':'.$slot;
    }

    private function setRevision(int $slot): void
    {
        try {
            Cache::forever($this->revisionKey($slot), (string) Str::uuid());
        } catch (\Throwable $exception) {
            Log::warning('SEO önbelleği geçersiz kılınamadı.', ['exception_type' => $exception::class]);
        }
    }
}
