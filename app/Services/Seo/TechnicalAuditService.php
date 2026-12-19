<?php

namespace App\Services\Seo;

use App\Jobs\RefreshSeoCache;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class TechnicalAuditService
{
    public function __construct(private SeoSettings $settings, private GeneralSettings $general, private SeoService $seo, private CrawlService $crawl) {}

    /** @return array{total:int,eligible:int,issues:array<string,int>,examples:array<string,list<string>>} */
    public function report(): array
    {
        return app(CrawlCacheService::class)->remember('audit', fn (): array => $this->buildReport());
    }

    /** @return array<string,mixed> */
    public function preview(): array
    {
        $key = app(CrawlCacheService::class)->key('audit');
        $report = Cache::get($key);
        if ($report !== null) {
            return $report;
        }
        if (Cache::add($key.':pending', true, 60)) {
            RefreshSeoCache::dispatch()->afterCommit();
        }

        return ['pending' => true, 'total' => 0, 'eligible' => 0, 'issues' => [], 'examples' => []];
    }

    /** @return array{total:int,eligible:int,issues:array<string,int>,examples:array<string,list<string>>} */
    private function buildReport(): array
    {
        $issues = [];
        $examples = [];
        $seen = [];
        $total = $eligible = 0;
        $flag = static function (string $reason, string $url) use (&$issues, &$examples): void {
            $issues[$reason] = ($issues[$reason] ?? 0) + 1;
            if (count($examples[$reason] ?? []) < 5) {
                $examples[$reason][] = $url;
            }
        };
        $home = route('home');
        if (! str_starts_with($home, 'https://')) {
            $flag('HTTPS kullanılmıyor', $home);
        }
        if ($this->general->maintenance_mode) {
            $flag('Bakım modu açık', $home);
        }
        if (! $this->settings->indexing_enabled) {
            $flag('Genel indeksleme kapalı', $home);
        }
        if (! $this->settings->schema_enabled) {
            $flag('Yapılandırılmış veri kapalı', $home);
        }
        if (! $this->settings->sitemap_enabled) {
            $flag('Site haritası kapalı', $home);
        }
        foreach ($this->crawl->entries(true) as [$kind, $url, $data, $record]) {
            $total++;
            $reason = $this->crawl->exclusion($url, $data);
            if ($reason !== null) {
                $flag($reason, $url);
            } elseif ($this->crawl->enabled()) {
                $eligible++;
            }
            $canonical = trim($data['canonical_url'] ?? '');
            if ($canonical !== '' && (! filter_var($canonical, FILTER_VALIDATE_URL) || ! in_array(parse_url($canonical, PHP_URL_SCHEME), ['http', 'https'], true) || parse_url($canonical, PHP_URL_FRAGMENT) !== null)) {
                $flag('Geçersiz veya parçalı canonical adresi', $url);
            }
            if ($reason !== null) {
                continue;
            }
            $meta = $this->seo->resolve($kind, $data, $record);
            foreach (['Başlık' => $meta->title, 'Açıklama' => $meta->description] as $label => $value) {
                $hash = sha1(Str::lower(Str::squish($value)));
                if (isset($seen[$label][$hash])) {
                    $flag($label.' tekrarı', $url.' ↔ '.$seen[$label][$hash]);
                } else {
                    $seen[$label][$hash] = $url;
                }
            }
            if (blank($meta->title) || mb_strlen($meta->title) > 60) {
                $flag('Başlık boş veya 60 karakteri aşıyor', $url);
            }
            if (mb_strlen($meta->description) > 160) {
                $flag('Açıklama 160 karakteri aşıyor', $url);
            }
            if ($record && in_array($meta->descriptionSource, ['Genel SEO', 'Firma tanımı', 'Sistem metni'], true)) {
                $flag('İçeriğe özel açıklama eksik', $url);
            }
            if ($meta->imageSource === 'Sistem görseli') {
                $flag('Paylaşımda sistem görseli kullanılıyor', $url);
            } elseif (blank($data['og_image_alt'] ?? null)) {
                $flag('Özel alternatif metin eksik', $url);
            }
        }
        arsort($issues);

        return compact('total', 'eligible', 'issues', 'examples');
    }
}
