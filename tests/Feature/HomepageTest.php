<?php

use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialMediaSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('homepage renders all sections and clearly identifies temporary content', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('lang="tr"', false)->assertSee('Ana içeriğe geç')
        ->assertSee('Hayata enerji veren doğru bağlantılar.')->assertDontSee('Elektrik malzemelerinde doğru bağlantı.')
        ->assertSee('Ürün grupları')->assertSee('Ahmetoğlu hakkında')
        ->assertSee('href="'.route('page.show', 'hakkimizda').'"', false)
        ->assertSeeInOrder(['Ahmetoğlu hakkında', 'Henüz yayımlanmış duyuru yok.', 'Neden Ahmetoğlu?', 'Ürün grupları'])
        ->assertSee('Referanslar')->assertSee('İletişim')
        ->assertSee('Ürün grupları ve görseller örnek sunumdur.')
        ->assertSee('Doğru malzeme, sağlam bağlantılar.')
        ->assertDontSee('Alternatif telefon')
        ->assertDontSee('Ürün seçkisi')
        ->assertDontSee('id="referanslar"', false)
        ->assertDontSee('id="iletisim"', false)
        ->assertDontSee('href="tel:', false)->assertDontSee('href="mailto:', false);
});

test('homepage integrates general branding contact social and seo settings', function () {
    $general = app(GeneralSettings::class);
    $general->site_name = 'Test Elektrik';
    $general->site_slogan = 'Projeleriniz için enerji';
    $general->company_description = 'Kurumsal tanıtım metni';
    $general->company_legal_name = 'Test Elektrik Ltd.';
    $general->copyright_text = 'Özel telif metni';
    $general->save();
    $branding = app(BrandingSettings::class);
    $branding->site_logo = 'branding/logo.png';
    $branding->footer_logo = 'branding/footer.png';
    $branding->favicon = 'branding/favicon.png';
    $branding->default_social_image = 'branding/social.png';
    $branding->default_product_image = 'branding/product.png';
    $branding->save();
    $contact = app(ContactSettings::class);
    $contact->phone = '+90 (212) 555 12 34';
    $contact->alternative_phone = '+90 212 555 12 35';
    $contact->whatsapp = '+90 555 123 45 67';
    $contact->email = 'info@example.test';
    $contact->address = 'Örnek Mahallesi';
    $contact->fax = '0212 555 12 36';
    $contact->working_hours['monday'] = ['opening_time' => '08:30', 'closing_time' => '18:00', 'is_closed' => false];
    $contact->google_maps_embed = '<iframe src="https://www.google.com/maps/embed?pb=test" onload="alert(1)"></iframe>';
    $contact->save();
    $social = app(SocialMediaSettings::class);
    $social->instagram_active = true;
    $social->instagram_url = 'https://www.instagram.com/example';
    $social->facebook_active = false;
    $social->facebook_url = 'https://www.facebook.com/example';
    $social->save();
    $seo = app(SeoSettings::class);
    $seo->meta_title = 'Özel başlık';
    $seo->title_suffix = '| Test Elektrik';
    $seo->meta_description = 'Özel açıklama';
    $seo->google_verification_code = 'google-code';
    $seo->bing_verification_code = 'bing-code';
    $seo->indexing_enabled = true;
    $seo->save();

    $this->get(route('home'))->assertOk()->assertSee('Test Elektrik')
        ->assertSee('Projeleriniz için enerji')->assertSee('Kurumsal tanıtım metni')->assertSee('Özel telif metni')
        ->assertSee('Test Elektrik Ltd.')->assertSee('branding/logo.png')->assertSee('branding/footer.png')
        ->assertSee('branding/favicon.png')->assertSee('branding/social.png')->assertDontSee('branding/product.png')
        ->assertSee('href="tel:+902125551234"', false)->assertSee('href="tel:+902125551235"', false)
        ->assertDontSee('Alternatif telefon')
        ->assertDontSee('https://wa.me/905551234567')->assertSee('mailto:info@example.test')->assertDontSee('<dd class="text-sm leading-7 whitespace-pre-line">Örnek Mahallesi', false)
        ->assertDontSee('0212 555 12 36')->assertDontSee('08:30 – 18:00')
        ->assertDontSee('https://www.google.com/maps/embed?pb=test')->assertDontSee('onload=', false)
        ->assertSee('https://www.instagram.com/example')->assertSee('aria-label="Instagram (yeni sekmede açılır)"', false)
        ->assertDontSee('https://www.facebook.com/example')
        ->assertSee('<title>Özel başlık | Test Elektrik</title>', false)->assertSee('Özel açıklama')
        ->assertSee('google-code')->assertSee('bing-code')->assertSee('index, follow');
});

test('homepage escapes settings text and rejects unsafe external links and maps', function () {
    $general = app(GeneralSettings::class);
    $general->site_slogan = '<script>alert("xss")</script>';
    $general->company_description = '<img src=x onerror=alert(1)>';
    $general->save();
    $social = app(SocialMediaSettings::class);
    $social->instagram_active = true;
    $social->instagram_url = 'javascript:alert(1)';
    $social->save();
    $contact = app(ContactSettings::class);
    $contact->google_maps_embed = '<iframe src="https://evil.example/maps/embed"></iframe>';
    $contact->email = 'invalid-email';
    $contact->phone = 'invalid-phone';
    $contact->save();

    $this->get(route('home'))->assertOk()->assertSee('&lt;script&gt;', false)
        ->assertSee('&lt;img', false)->assertDontSee('<script>alert(', false)
        ->assertDontSee('<img src=x', false)->assertDontSee('javascript:', false)
        ->assertDontSee('https://evil.example')->assertDontSee('mailto:invalid-email')
        ->assertDontSee('href="tel:', false)->assertSee('noindex, nofollow');
});
