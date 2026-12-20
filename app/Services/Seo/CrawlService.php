<?php

namespace App\Services\Seo;

use App\Models\Catalog;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\CategoryTreeService;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Generator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use XMLWriter;

final class CrawlService
{
    private const PART_SIZE = 10000;

    /** @var list<string>|null */
    private ?array $paths = null;

    public const PATH_PATTERN = '~\A/(?!/)[A-Za-z0-9/_\-.]*\z~D';

    public function __construct(private SeoSettings $seo, private GeneralSettings $general) {}

    public function enabled(): bool
    {
        return $this->seo->indexing_enabled && $this->seo->sitemap_enabled && ! $this->general->maintenance_mode && ! in_array('/', $this->exclusions(), true);
    }

    /** @return list<string> */
    private function exclusions(): array
    {
        if ($this->paths !== null) {
            return $this->paths;
        }

        $paths = preg_split('/\R/', (string) $this->seo->robots_disallow);

        return $this->paths = array_values(array_unique(['/admin', '/livewire', ...array_filter(array_map('trim', $paths), fn (string $path): bool => preg_match(self::PATH_PATTERN, $path) === 1)]));
    }

    public function robots(): string
    {
        $lines = ['User-agent: *'];
        foreach ($this->exclusions() as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        if ($this->enabled()) {
            $lines[] = 'Sitemap: '.route('seo.sitemap');
        }

        return implode("\n", $lines)."\n";
    }

    /** @return Generator<int,array{string,string,array<string,mixed>,?Model}> */
    public function entries(bool $audit = false): Generator
    {
        foreach (['home' => 'home', 'catalog' => 'product.index', 'contact' => 'contact.show'] as $kind => $route) {
            yield [$kind, route($route), $this->seo->profiles[$kind] ?? [], null];
        }
        foreach (['catalog.index' => 'Kataloglar', 'reference.index' => 'Referanslar'] as $route => $title) {
            yield ['page', route($route), array_replace($this->seo->profiles[$route === 'reference.index' ? 'reference' : 'documents'] ?? [], ['title' => $title, 'canonical_url' => route($route)]), null];
        }
        foreach (Catalog::where('is_active', true)->orderBy('id')->lazyById(500) as $record) {
            $url = route('catalog.show', $record);
            yield ['page', $url, [
                'title' => $record->name, 'meta_title' => $record->meta_title, 'meta_description' => $record->meta_description,
                'og_image_alt' => $record->og_image_alt, 'description' => $record->description, 'is_indexable' => $record->is_indexable, 'canonical_url' => $url,
            ], $audit ? $record : null];
        }
        $tree = new CategoryTreeService;
        $queries = [
            'page' => Page::where('is_active', true),
            'category' => Category::whereIntegerInRaw('id', $tree->ids()),
            'product' => Product::publiclyVisible($tree),
        ];
        $usesProductCategory = $audit && str_contains($this->seo->templates['product'] ?? '', '{category_name}');
        foreach ($queries as $kind => $query) {
            if ($audit) {
                $collections = $kind === 'category' ? ['social_image', 'cover'] : ['social_image'];
                $query->with(['media' => fn ($relation) => $relation->whereIn('collection_name', $collections)]);
                if ($kind === 'product') {
                    $query->with('coverMedia');
                }
            } else {
                $query->select(['id', 'slug', 'canonical_url', 'is_indexable']);
                foreach ($query->toBase()->lazyById(500) as $row) {
                    yield [$kind, route($kind.'.show', $row->slug), (array) $row, null];
                }

                continue;
            }

            foreach ($query->lazyById(500) as $record) {
                $data = $record->getAttributes();
                if ($kind === 'product' && $usesProductCategory) {
                    $data['category_name'] = $tree->find($record->category_id)?->name;
                }
                yield [$kind, route($kind.'.show', $record->slug), $data, $record];
            }
        }
    }

    /** @param array<string,mixed> $data */
    public function exclusion(string $url, array $data): ?string
    {
        if (! ($data['is_indexable'] ?? true)) {
            return 'Dizine ekleme kapalı';
        }
        if (filled($data['canonical_url'] ?? null) && trim($data['canonical_url']) !== $url) {
            return 'Farklı tercih edilen adres';
        }
        if (Str::startsWith(parse_url($url, PHP_URL_PATH) ?: '/', $this->exclusions())) {
            return 'robots.txt engeli';
        }

        return null;
    }

    public function sitemap(?int $part = null): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        $key = app(CrawlCacheService::class)->key('sitemap');
        $count = Cache::remember($key, 300, function () use ($key): int {
            $count = 0;
            $urls = [];
            $number = 1;
            foreach ($this->entries() as [, $url, $data]) {
                if ($this->exclusion($url, $data) !== null) {
                    continue;
                }
                $urls[] = $url;
                $count++;
                if (count($urls) === self::PART_SIZE) {
                    Cache::put($key.':'.$number++, $this->xml($urls), 600);
                    $urls = [];
                }
            }
            if ($urls !== [] || $count === 0) {
                Cache::put($key.':'.$number, $this->xml($urls), 600);
            }

            return $count;
        });
        if ($part !== null) {
            return $count > self::PART_SIZE && $part <= (int) ceil($count / self::PART_SIZE)
                ? Cache::get($key.':'.$part) : null;
        }
        if ($count <= self::PART_SIZE) {
            return Cache::get($key.':1');
        }

        return $this->xml(array_map(fn (int $number): string => route('seo.part', $number), range(1, (int) ceil($count / self::PART_SIZE))), true);
    }

    /** @param list<string> $urls */
    private function xml(array $urls, bool $index = false): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($index ? 'sitemapindex' : 'urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($urls as $url) {
            $xml->startElement($index ? 'sitemap' : 'url');
            $xml->writeElement('loc', $url);
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
