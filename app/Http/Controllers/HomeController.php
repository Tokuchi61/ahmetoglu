<?php

namespace App\Http\Controllers;

use App\Rules\GoogleMapsEmbed;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialMediaSettings;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(
        GeneralSettings $general,
        BrandingSettings $branding,
        ContactSettings $contact,
        SocialMediaSettings $social,
        SeoSettings $seo,
    ): View {
        $categories = [
            ['name' => 'Kablo ve İletkenler', 'description' => 'Enerjinin her noktaya güvenle ulaşması için.', 'type' => 'cable'],
            ['name' => 'Şalt Malzemeleri', 'description' => 'Kontrol, koruma ve kesintisiz çalışma.', 'type' => 'breaker'],
            ['name' => 'Aydınlatma', 'description' => 'Mekânınıza uygun aydınlatma çözümleri.', 'type' => 'lighting'],
            ['name' => 'Anahtar ve Priz', 'description' => 'Yaşam alanları için işlevsel detaylar.', 'type' => 'socket'],
            ['name' => 'Pano ve Dağıtım', 'description' => 'Düzenli ve erişilebilir enerji altyapısı.', 'type' => 'panel'],
            ['name' => 'Tesisat Malzemeleri', 'description' => 'Uygulamanın her aşaması için tamamlayıcılar.', 'type' => 'accessory'],
        ];
        $products = [
            ['name' => 'Otomatik Devre Kesici', 'category' => 'Şalt malzemeleri', 'detail' => 'Elektrik devreleri için koruma çözümleri', 'type' => 'breaker'],
            ['name' => 'Bakır İletken Kablo', 'category' => 'Kablo ve iletkenler', 'detail' => 'Tesisat ihtiyaçlarına uygun kablo seçenekleri', 'type' => 'cable'],
            ['name' => 'LED Aydınlatma', 'category' => 'Aydınlatma', 'detail' => 'İç mekânlar için verimli aydınlatma', 'type' => 'lighting'],
            ['name' => 'Topraklı Priz', 'category' => 'Anahtar ve priz', 'detail' => 'Günlük kullanıma uygun bağlantı çözümleri', 'type' => 'socket'],
        ];
        $socialLinks = [];

        foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X'] as $platform => $label) {
            $url = $social->{$platform.'_url'};

            if ($social->{$platform.'_active'} && $this->isWebUrl($url)) {
                $socialLinks[] = ['label' => $label, 'url' => $url];
            }
        }

        $phone = $this->phoneLink($contact->phone);
        $alternativePhone = $this->phoneLink($contact->alternative_phone);
        $whatsapp = preg_replace('/\D/', '', $contact->whatsapp ?? '');
        $whatsappUrl = strlen($whatsapp) >= 10 && strlen($whatsapp) <= 15 ? 'https://wa.me/'.$whatsapp : null;
        $email = filter_var($contact->email, FILTER_VALIDATE_EMAIL) ? $contact->email : null;
        $mapEmbed = $contact->google_maps_embed ? GoogleMapsEmbed::sanitize($contact->google_maps_embed) : null;
        $title = ($seo->meta_title ?: $general->site_name.' | Elektrik Malzemeleri').($seo->title_suffix ? ' '.$seo->title_suffix : '');
        $description = $seo->meta_description ?: ($general->company_description ?: 'Ahmetoğlu ile kablo, şalt, aydınlatma ve elektrik tesisat malzemelerini keşfedin. Projeniz için ihtiyacınız olan çözümleri birlikte değerlendirelim.');

        return view('home', compact(
            'general', 'branding', 'contact', 'seo', 'categories', 'products', 'socialLinks',
            'phone', 'alternativePhone', 'whatsappUrl', 'email', 'mapEmbed', 'title', 'description',
        ));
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
