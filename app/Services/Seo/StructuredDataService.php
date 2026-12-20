<?php

namespace App\Services\Seo;

use App\Data\SeoData;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;

final class StructuredDataService
{
    public function __construct(private GeneralSettings $general, private ContactSettings $contact, private BrandingSettings $branding) {}

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function graph(string $view, array $data, SeoData $seo): array
    {
        $home = route('home');
        $company = $home.'#organization';
        $website = $home.'#website';
        $url = $seo->url;
        $page = [
            '@type' => match ($view) {
                'contact.index' => 'ContactPage',
                'product.index','category.show' => 'CollectionPage',
                default => 'WebPage',
            },
            '@id' => $url.'#webpage', 'url' => $url, 'name' => $seo->title, 'description' => $seo->description,
            'inLanguage' => 'tr-TR', 'isPartOf' => ['@id' => $website],
        ];
        $nodes = [];
        if (in_array($view, ['home.index', 'contact.index'], true)) {
            $nodes[] = array_filter([
                '@type' => 'Organization', '@id' => $company, 'name' => $seo->site, 'url' => $home,
                'legalName' => $this->general->company_legal_name,
                'logo' => $this->branding->site_logo ? url($this->branding->imageUrl('site_logo')) : null,
                'telephone' => preg_match('/^[+0-9 ()-]+$/', $this->contact->phone ?? '') ? $this->contact->phone : null,
                'email' => filter_var($this->contact->email, FILTER_VALIDATE_EMAIL),
                'address' => $this->contact->address,
            ]);
            $page['about'] = ['@id' => $company];
        }
        if ($view === 'home.index') {
            $nodes[] = ['@type' => 'WebSite', '@id' => $website, 'url' => $home, 'name' => $seo->site, 'publisher' => ['@id' => $company], 'inLanguage' => 'tr-TR'];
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
        } elseif (isset($data['products']) && in_array($view, ['product.index', 'category.show'], true) && $data['products']->isNotEmpty()) {
            $items = [];
            foreach ($data['products'] as $product) {
                $items[] = ['@type' => 'ListItem', 'position' => $data['products']->firstItem() + count($items), 'url' => route('product.show', $product->slug), 'name' => $product->name];
            }
            $page['mainEntity'] = ['@type' => 'ItemList', 'itemListElement' => $items];
        }

        return ['@context' => 'https://schema.org', '@graph' => [$page, ...$nodes]];
    }
}
