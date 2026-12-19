<?php

namespace App\Console\Commands;

use App\Services\Seo\CrawlCacheService;
use App\Services\Seo\CrawlService;
use App\Services\Seo\TechnicalAuditService;
use Illuminate\Console\Command;

final class RefreshSeoCache extends Command
{
    protected $signature = 'seo:refresh-cache';

    protected $description = 'Site haritası parçalarını ve teknik SEO raporunu Redis olmadan hazırlar.';

    public function handle(CrawlCacheService $cache, CrawlService $crawl, TechnicalAuditService $audit): int
    {
        $cache->invalidate();
        $crawl->sitemap();
        $report = $audit->report();
        $this->info($report['total'].' adres için SEO önbelleği hazırlandı.');

        return self::SUCCESS;
    }
}
