<?php

namespace App\Http\Controllers;

use App\Services\Seo\CrawlService;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    public function robots(CrawlService $crawl): Response
    {
        return response($crawl->robots(), 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }

    public function sitemap(CrawlService $crawl, ?int $part = null): Response
    {
        $xml = $crawl->sitemap($part);
        abort_if($xml === null, 404);

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
