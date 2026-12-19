<?php

namespace App\Jobs;

use App\Services\Seo\CrawlService;
use App\Services\Seo\TechnicalAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\URL;

final class RefreshSeoCache implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public string $root;

    public function __construct()
    {
        $this->root = url('/');
        $this->onConnection('database')->onQueue('seo');
    }

    public function handle(TechnicalAuditService $audit, CrawlService $crawl): void
    {
        URL::forceRootUrl($this->root);
        try {
            $crawl->sitemap();
            $audit->report();
        } finally {
            URL::forceRootUrl(null);
        }
    }
}
