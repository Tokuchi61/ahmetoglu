<?php

namespace App\Services\Seo;

use App\Data\SeoData;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class SeoService
{
    public function __construct(private GeneralSettings $general, private SeoSettings $settings, private SeoTemplateService $templates, private SocialPreviewService $images) {}

    /** @param array<string,mixed> $view */
    public function forView(string $name, array $view): SeoData
    {
        if (in_array($name, ['catalog.index', 'catalog.show', 'reference.index'], true)) {
            $profile = $this->settings->profiles[$name === 'reference.index' ? 'reference' : 'documents'] ?? [];

            return $this->resolve('page', [
                'meta_title' => $view['catalog']->meta_title ?? $profile['meta_title'] ?? null,
                'title' => $view['catalog']->name ?? ($name === 'reference.index' ? 'Referanslar' : 'Kataloglar'),
                'meta_description' => $view['catalog']->meta_description ?? $view['catalog']->description ?? $profile['meta_description'] ?? null,
                'is_indexable' => $view['catalog']->is_indexable ?? true,
                'og_image_alt' => $view['catalog']->og_image_alt ?? '',
                'canonical_url' => request()->url(),
            ], $view['catalog'] ?? null);
        }

        $kind = match ($name) {
            'product.index' => 'catalog',
            'product.show' => 'product',
            'page.show' => 'page',
            'category.show' => 'category',
            'contact.index' => 'contact',
            'home.index' => 'home'
        };
        $record = in_array($kind, ['product', 'category', 'page'], true) ? $view[$kind] : null;
        $data = $record?->getAttributes() ?? ($this->settings->profiles[$kind] ?? []);
        if ($kind === 'product' && str_contains($this->settings->templates['product'] ?? '', '{category_name}')) {
            $data['category_name'] = $view['categories']->sortBy('id')->first()?->name;
        }
        if ($kind === 'page') {
            $data['content'] = $view['content'];
        }

        return $this->resolve($kind, $data, $record);
    }

    public static function plain(mixed $value): string
    {
        if (is_array($value)) {
            return implode(' ', array_filter(array_map(self::plain(...), $value['content'] ?? [$value['text'] ?? ''])));
        }

        return is_string($value) ? Str::squish(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ' ', $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    }

    /** @param array<string,mixed> $data
     * @param array<string,mixed> $draft */
    public function resolve(string $kind, array $data, ?Model $record = null, array $draft = []): SeoData
    {
        $site = $this->general->site_name;
        $global = array_replace($this->settings->toArray(), $draft);
        $field = static fn (string $key): string => is_string($data[$key] ?? null) ? trim($data[$key]) : '';
        $name = match ($kind) {
            'home' => $global['meta_title'] ?: $site.' | Elektrik Malzemeleri',
            'catalog' => 'Ürünler',
            'contact' => 'İletişim | '.$site,
            'page' => $field('title'),
            default => $field('name')
        };
        $template = $global['templates'][$kind] ?? '';
        $generated = is_string($template) ? $this->templates->render($template, [
            '{site_name}' => $site,
            '{site_slogan}' => $this->general->site_slogan ?? '',
            '{separator}' => '|',
            '{product_name}' => $name,
            '{product_code}' => str_contains($template, '{product_code}') && app(ProductSettings::class)->show_code ? $field('product_code') : '',
            '{page_title}' => $name,
            '{category_name}' => $kind === 'category' ? $name : $field('category_name'),
        ]) : '';
        $title = $field('meta_title') ?: ($generated ?: $name);
        $suffix = trim((string) $global['title_suffix']);
        if (($data['use_title_suffix'] ?? true) && $suffix !== '' && ! str_ends_with($title, $suffix)) {
            $title = trim($title.' '.$suffix);
        }
        $explicitDescription = $field('meta_description');
        $shortDescription = self::plain($field('short_description'));
        $content = $explicitDescription || $shortDescription ? '' : self::plain($data['content'] ?? $data['description'] ?? '');
        $fallback = match ($kind) {
            'contact' => $site.' iletişim bilgileri, çalışma saatleri ve iletişim formu.',
            'catalog' => 'Ürün gruplarımızı ve teknik özelliklerini inceleyin.',
            default => ''
        };
        $sources = [
            'SEO açıklaması' => $explicitDescription,
            'Kısa açıklama' => $shortDescription,
            'İçerik' => Str::limit($content, 157),
            'Sayfa varsayılanı' => $fallback,
            'Genel SEO' => $global['meta_description'],
            'Firma tanımı' => self::plain($this->general->company_description),
            'Sistem metni' => 'Ahmetoğlu ile kablo, şalt, aydınlatma ve elektrik tesisat malzemelerini keşfedin. Projeniz için ihtiyacınız olan çözümleri birlikte değerlendirelim.',
        ];
        $source = array_key_first(array_filter($sources));
        $description = $sources[$source];
        $canonical = $this->canonicalUrl($kind, $field('slug') ?: Str::slug($name, '-', 'tr'), $field('canonical_url'));
        $enabled = $global['indexing_enabled'] ?? false;
        $robots = ($enabled && ($data['is_indexable'] ?? true) ? 'index' : 'noindex').', '.($enabled && ($data['is_followable'] ?? true) ? 'follow' : 'nofollow');
        [$image, $imageSource] = $this->images->image($kind, $data, $record);
        $custom = $data['custom_social'] ?? false;

        return new SeoData(
            title: $title,
            description: $description,
            url: $canonical,
            robots: $robots,
            socialTitle: $custom && $field('og_title') ? $field('og_title') : $title,
            socialDescription: $custom && $field('og_description') ? $field('og_description') : $description,
            image: $image,
            alt: $field('og_image_alt') ?: ($name ?: $title),
            site: $site,
            titleSource: $field('meta_title') ? 'SEO başlığı' : ($generated ? 'Başlık şablonu' : 'Ad veya varsayılan başlık'),
            descriptionSource: $source,
            imageSource: $imageSource,
        );
    }

    public function canonicalUrl(string $kind, string $slug, ?string $override = null): string
    {
        $override = trim($override ?? '');
        if ($this->isWebUrl($override) && parse_url($override, PHP_URL_FRAGMENT) === null) {
            return $override;
        }

        $slug = Str::slug($slug) ?: 'taslak';

        return match ($kind) {
            'home' => route('home'),
            'catalog' => route('product.index'),
            'contact' => route('contact.show'),
            'product' => $this->isWebUrl((string) config('app.url'))
                ? rtrim((string) config('app.url'), '/').route('product.show', ['slug' => $slug], false)
                : route('product.show', ['slug' => $slug]),
            default => route($kind.'.show', ['slug' => $slug]),
        };
    }

    public function isWebUrl(?string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }
}
