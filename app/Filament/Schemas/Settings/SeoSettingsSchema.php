<?php

namespace App\Filament\Schemas\Settings;

use App\Filament\Schemas\Seo\SeoFields;
use App\Services\Seo\CrawlService;
use App\Services\Seo\SeoTemplateService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class SeoSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Section::make('Arama sonucu bilgileri')->icon(Heroicon::OutlinedMagnifyingGlass)->compact()
                ->description('Sayfalarda özel SEO bilgisi bulunmadığında kullanılacak varsayılan metinler.')
                ->columns(['default' => 1, 'md' => 3])->schema([
                    TextInput::make('meta_title')->live(debounce: 450)->rule('string')->label('Varsayılan meta başlığı')->maxLength(255)->columnSpan(['md' => 2]),
                    TextInput::make('title_suffix')->live(debounce: 450)->rule('string')->label('Başlık son eki')->maxLength(100),
                    Textarea::make('meta_description')->live(debounce: 450)->rule('string')->label('Varsayılan meta açıklaması')->maxLength(500)->rows(3)->columnSpanFull(),
                ]),
            Section::make('Teknik SEO')->key('technical-seo')->compact()
                ->description('Denetim kaydedilmiş ayarlar ve yayındaki içerikler üzerinde çalışır.')
                ->columns(['default' => 1, 'md' => 2])->schema([
                    Toggle::make('sitemap_enabled')->label('XML site haritasını yayımla')->helperText('Genel indeksleme açıkken /sitemap.xml üzerinden erişilir.'),
                    Toggle::make('schema_enabled')->label('Schema.org verilerini yayımla')->helperText('Sayfa türüne uygun JSON-LD üretir.'),
                    Textarea::make('robots_disallow')->label('robots.txt ile taramaya kapatılacak yollar')->rows(3)->columnSpanFull()->maxLength(3000)
                        ->placeholder('/urunler/ornek')->helperText('Her satıra / ile başlayan bir yol yazın. Eşleşme yolun başından yapılır. / tüm siteyi engeller. /admin ve /livewire her zaman kapalıdır.')
                        ->rules([fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                            foreach (preg_split('/\R/', (string) $value) as $path) {
                                if (trim($path) !== '' && ! preg_match(CrawlService::PATH_PATTERN, trim($path))) {
                                    $fail('Yalnızca / ile başlayan yerel yollar girin. Alan adı veya robots.txt komutu eklemeyin.');

                                    return;
                                }
                            }
                        }]),
                ]),
            Section::make('Başlık şablonları')->collapsible()->collapsed()->columns(['default' => 1, 'md' => 2])->description('Bir değişkene tıklayarak sona ekleyin. Özel SEO başlığı önceliklidir.')->schema([
                self::template('product', 'Ürün'), self::template('category', 'Kategori'), self::template('page', 'Sayfa'),
                self::template('home', 'Ana sayfa'), self::template('catalog', 'Ürün listesi'), self::template('contact', 'İletişim'),
            ]),
            Section::make('Katalog ve referans dizinleri')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('profiles.documents.meta_title')->label('Kataloglar SEO başlığı')->maxLength(160),
                TextInput::make('profiles.reference.meta_title')->label('Referanslar SEO başlığı')->maxLength(160),
                Textarea::make('profiles.documents.meta_description')->label('Kataloglar SEO açıklaması')->maxLength(320),
                Textarea::make('profiles.reference.meta_description')->label('Referanslar SEO açıklaması')->maxLength(320),
            ]),
            Tabs::make('Sabit sayfalar')->tabs([
                Tab::make('Ana sayfa')->schema(SeoFields::components('home', true)),
                Tab::make('Ürün listesi')->schema(SeoFields::components('catalog', true)),
                Tab::make('İletişim')->schema(SeoFields::components('contact', true)),
            ]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('İndeksleme')->icon(Heroicon::OutlinedGlobeAlt)->compact()
                    ->description('Arama motorlarının herkese açık sayfaları indekslemesini yönetin.')->schema([
                        Toggle::make('indexing_enabled')->live()->label('İndekslemeye izin ver')->required()->inline(false)
                            ->helperText('Kapalıyken arama motorlarına herkese açık sayfaları indekslememeleri bildirilir.'),
                    ]),
                Section::make('Site doğrulaması')->icon(Heroicon::OutlinedShieldCheck)->compact()
                    ->description('Arama motoru yönetim araçlarının verdiği doğrulama değerleri.')->schema([
                        self::verificationInput('google_verification_code', 'Google Search Console doğrulama kodu'),
                        self::verificationInput('bing_verification_code', 'Bing Webmaster doğrulama kodu'),
                    ]),
            ]),
        ];
    }

    private static function template(string $kind, string $label): TextInput
    {
        $path = 'templates.'.$kind;
        $tokens = array_merge(SeoTemplateService::FIELDS[$kind], SeoTemplateService::TOKENS);

        return TextInput::make($path)->label($label)->maxLength(255)->live(debounce: 450)
            ->hintActions(array_map(fn (string $token): Action => Action::make($kind.'_'.trim($token, '{}'))->label($token)
                ->action(function (Get $get, Set $set) use ($path, $token): void {
                    $set($path, trim($get($path).' '.$token));
                }), $tokens))
            ->rules([fn () => function (string $attribute, mixed $value, \Closure $fail) use ($tokens): void {
                if (! is_string($value) || strpbrk(str_replace($tokens, '', $value), '{}<>') !== false) {
                    $fail('Yalnızca listelenen değişkenleri ve düz metin kullanın.');
                }
            }]);
    }

    protected static function verificationInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->rule('string')->label($label)->maxLength(255)->regex('/\A[A-Za-z0-9_-]+\z/D')
            ->helperText('Yalnızca doğrulama değerini girin; HTML meta etiketi eklemeyin.')
            ->validationMessages(['regex' => 'Doğrulama kodu yalnızca harf, rakam, tire ve alt çizgi içerebilir.']);
    }
}
