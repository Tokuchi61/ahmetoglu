<?php

namespace App\Services\Seo;

use App\Data\SeoData;
use App\Models\Product;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class StructuredDataService
{
    public function __construct(private GeneralSettings $general, private ContactSettings $contact, private BrandingSettings $branding, private SeoService $seo) {}

    /** @param array<string,mixed> $data
     * @param  list<string>  $socialUrls
     * @return array<string,mixed>
     */
    public function graph(string $view, array $data, SeoData $seo, array $socialUrls = []): array
    {
        $home = route('home');
        $configuredHome = trim((string) config('app.url'));
        $siteHome = $this->seo->isWebUrl($configuredHome) && strpbrk($configuredHome, '?#') === false
            ? rtrim($configuredHome, '/').'/' : $home;
        $company = $siteHome.'#organization';
        $website = $siteHome.'#website';
        $url = $seo->url;
        $page = [
            '@type' => match ($view) {
                'contact.index' => 'ContactPage',
                'product.index', 'category.show', 'catalog.index', 'reference.index' => 'CollectionPage',
                default => 'WebPage',
            },
            '@id' => $url.'#webpage', 'url' => $url, 'name' => $seo->title, 'description' => $seo->description,
            'inLanguage' => 'tr-TR', 'isPartOf' => ['@id' => $website],
        ];
        $nodes = [];
        if (in_array($view, ['home.index', 'contact.index'], true)) {
            $nodes[] = $this->organization($company, $siteHome, $seo->site, $socialUrls);
            $page['about'] = ['@id' => $company];
        }
        if ($view === 'home.index') {
            $nodes[] = ['@type' => 'WebSite', '@id' => $website, 'url' => $siteHome, 'name' => $seo->site, 'publisher' => ['@id' => $company], 'inLanguage' => 'tr-TR'];
        } else {
            $links = [['label' => 'Ana sayfa', 'url' => $home], ...($data['breadcrumbs'] ?? [])];
            $links[] = ['label' => match ($view) {
                'product.show' => $data['product']->name,
                'page.show' => $data['page']->title,
                'category.show' => $data['category']->name,
                'contact.index' => 'İletişim',
                'catalog.index' => 'Kataloglar',
                'catalog.show' => $data['catalog']->name,
                'reference.index' => 'Referanslar',
                default => 'Ürünler',
            }, 'url' => $url];
            $items = [];
            foreach ($links as $link) {
                $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $link['label'], 'item' => $link['url']];
            }
            $page['breadcrumb'] = ['@id' => $url.'#breadcrumb'];
            $nodes[] = ['@type' => 'BreadcrumbList', '@id' => $url.'#breadcrumb', 'itemListElement' => $items];
        }
        if ($view === 'product.show') {
            $product = $data['product'];
            $cover = $product->coverUrl();
            $page['mainEntity'] = array_filter([
                '@type' => 'Product', '@id' => $url.'#product', 'url' => $url, 'name' => $product->name,
                'sku' => app(ProductSettings::class)->show_code ? $product->product_code : null, 'description' => $seo->description,
                'image' => $cover ? url($cover) : ($seo->imageSource === 'Sistem görseli' ? null : $seo->image),
                'additionalProperty' => array_map(fn (array $row): array => ['@type' => 'PropertyValue', 'name' => $row['name'], 'value' => $row['value']], $product->specifications ?? []),
            ], fn (mixed $value): bool => filled($value));
        } else {
            $lists = $this->listingEntities($view, $data);
            if ($lists !== []) {
                $page['mainEntity'] = count($lists) === 1 ? $lists[0] : $lists;
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => [$page, ...$nodes]];
    }

    /** @param list<string> $socialUrls */
    private function organization(string $id, string $home, string $name, array $socialUrls): array
    {
        $email = filter_var(trim($this->contact->email ?? ''), FILTER_VALIDATE_EMAIL) ?: null;
        $phone = $this->telephone($this->contact->phone);
        $alternative = $this->telephone($this->contact->alternative_phone);
        $contactPoints = [];
        if ($phone || $email) {
            $contactPoints[] = array_filter(['@type' => 'ContactPoint', 'telephone' => $phone, 'email' => $email]);
        }
        if ($alternative && $alternative !== $phone) {
            $contactPoints[] = ['@type' => 'ContactPoint', 'telephone' => $alternative];
        }
        $address = SeoService::plain($this->contact->address);
        $logo = filled($this->branding->site_logo) ? $this->branding->imageUrl('site_logo') : null;
        if ($logo && str_starts_with($logo, '/') && ! str_starts_with($logo, '//')) {
            $logo = url($logo);
        }

        $profiles = [];
        foreach ($socialUrls as $url) {
            $parts = parse_url($url);
            if (! $this->seo->isWebUrl($url) || isset($parts['user']) || isset($parts['pass'])) {
                continue;
            }
            $key = strtolower($parts['host']).($parts['port'] ?? '').rtrim($parts['path'] ?? '', '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
            $profiles[$key] ??= $url;
        }

        return array_filter([
            '@type' => 'Organization',
            '@id' => $id,
            'url' => $home,
            'name' => SeoService::plain($name),
            'legalName' => SeoService::plain($this->general->company_legal_name),
            'description' => SeoService::plain($this->general->company_description),
            'logo' => $this->seo->isWebUrl($logo) ? $logo : null,
            'telephone' => $phone,
            'email' => $email,
            'address' => $address !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => $address] : null,
            'contactPoint' => $contactPoints,
            'sameAs' => array_values($profiles),
        ]);
    }

    private function telephone(?string $value): ?string
    {
        $number = preg_replace('/[ ()-]/', '', trim($value ?? ''));

        return preg_match('/^\\+?\\d{7,15}$/D', $number) ? $number : null;
    }

    /** @param array<string,mixed> $data */
    private function listingEntities(string $view, array $data): array
    {
        $lists = [];
        if (in_array($view, ['product.index', 'category.show'], true)) {
            $lists[] = $this->itemList('Ürünler', $data['products'], fn (Product $product): string => $this->seo->canonicalUrl('product', $product->slug, $product->canonical_url));
        }
        if (in_array($view, ['home.index', 'product.index', 'category.show'], true)) {
            $categories = $view === 'home.index' ? $data['categories'] : $this->visibleCategories($data['tree']);
            $lists[] = $this->itemList('Kategoriler', $categories, fn (object|array $category): ?string => is_object($category)
                ? $this->seo->canonicalUrl('category', $category->slug, $category->canonical_url)
                : null);
        }
        if ($view === 'catalog.index') {
            $lists[] = $this->itemList('Kataloglar', $data['catalogs'], fn (object $catalog): string => route('catalog.show', $catalog));
        }
        if ($view === 'reference.index') {
            $lists[] = $this->itemList('Referanslar', $data['references'], fn (object $reference): ?string => $reference->website);
        }

        return array_values(array_filter($lists));
    }

    private function visibleCategories(iterable $tree, int $parent = 0): iterable
    {
        foreach ($tree[$parent] ?? [] as $category) {
            yield $category;
            yield from $this->visibleCategories($tree, $category->id);
        }
    }

    private function itemList(string $name, iterable $records, callable $urlFor): ?array
    {
        $items = [];
        $position = $records instanceof LengthAwarePaginator ? $records->firstItem() : 1;
        foreach ($records as $record) {
            $url = $urlFor($record);
            if ($this->seo->isWebUrl($url)) {
                $items[] = ['@type' => 'ListItem', 'position' => $position, 'name' => $record->name, 'url' => $url];
            }
            $position++;
        }

        return $items === [] ? null : ['@type' => 'ItemList', 'name' => $name, 'itemListElement' => $items];
    }
}
