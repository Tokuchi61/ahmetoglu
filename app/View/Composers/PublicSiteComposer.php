<?php

namespace App\View\Composers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Page;
use App\Rules\GoogleMapsEmbed;
use App\Services\CategoryTreeService;
use App\Services\Seo\SeoService;
use App\Services\Seo\StructuredDataService;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialMediaSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PublicSiteComposer
{
    public function compose(View $view): void
    {
        $general = app(GeneralSettings::class);
        $branding = app(BrandingSettings::class);
        $contact = app(ContactSettings::class);
        $social = app(SocialMediaSettings::class);
        $seo = app(SeoSettings::class);
        $socialLinks = [];

        foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X'] as $platform => $label) {
            $url = $social->{$platform.'_url'};

            if ($social->{$platform.'_active'} && $this->isWebUrl($url)) {
                $socialLinks[] = ['platform' => $platform, 'label' => $label, 'url' => $url];
            }
        }

        $phone = $this->phoneLink($contact->phone);
        $alternativePhone = $this->phoneLink($contact->alternative_phone);
        $whatsapp = preg_replace('/\D/', '', $contact->whatsapp ?? '');
        $whatsappUrl = strlen($whatsapp) >= 10 && strlen($whatsapp) <= 15 ? 'https://wa.me/'.$whatsapp : null;
        $email = filter_var($contact->email, FILTER_VALIDATE_EMAIL) ? $contact->email : null;
        $mapEmbed = in_array($view->name(), ['home.index', 'contact.index'], true) && $contact->google_maps_embed
            ? GoogleMapsEmbed::sanitize($contact->google_maps_embed) : null;
        $metadata = app(SeoService::class)->forView($view->name(), $view->getData());
        $schema = $seo->schema_enabled ? app(StructuredDataService::class)->graph($view->name(), $view->getData(), $metadata, array_column($socialLinks, 'url')) : null;
        request()->attributes->set('seo.robots', $metadata->robots);

        $productSettings = app(ProductSettings::class);
        $catalogGroups = $view->getData()['catalogGroups'] ?? (! $productSettings->show_empty_categories ? (new CategoryTreeService)->footerGroups() : Category::whereNull('parent_id')
            ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->orderBy('id')->limit(4)->get(['name', 'slug']));
        $publishedPages = Page::query()->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query->where('show_in_menu', true)->orWhere('show_in_footer', true))
            ->orderBy('title')->toBase()->get(['title', 'slug', 'show_in_menu', 'show_in_footer']);
        $navigationPages = $publishedPages->where('show_in_menu', true);
        $footerPages = $publishedPages->where('show_in_footer', true);
        $formToken = $view->name() === 'contact.index' ? StoreContactRequest::issueToken() : null;
        $view->with('formToken', $formToken);
        $defaults = compact('productSettings', 'catalogGroups', 'general', 'branding', 'contact', 'seo', 'socialLinks', 'phone', 'alternativePhone', 'whatsappUrl', 'email', 'mapEmbed', 'metadata', 'schema', 'navigationPages', 'footerPages');
        $view->with([...$defaults, ...$view->getData()]);
    }

    private function phoneLink(?string $number): ?string
    {
        $normalized = preg_replace('/[^\d+]/', '', $number ?? '');

        return preg_match('/^\+?\d{7,15}$/', $normalized) ? 'tel:'.$normalized : null;
    }

    private function isWebUrl(?string $url): bool
    {
        return $url !== null && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }
}
