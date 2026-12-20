<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\Reference;
use App\Models\Slide;
use App\Settings\ProductSettings;

final class HomeService
{
    public function __construct(private readonly CategoryService $categories, private readonly ProductService $products) {}

    /** @return array<string,mixed> */
    public function getContent(): array
    {
        $announcements = Announcement::where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->limit(6)->get();
        $references = Reference::where('show_on_home', true)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->limit(12)->get();
        $slides = Slide::where('is_active', true)->with('media')->orderBy('sort_order')->orderBy('id')->limit(10)->get();

        $tree = new CategoryTreeService;
        if ($tree->footerGroups()->isNotEmpty() || Category::withTrashed()->exists()) {
            $categories = $this->categories->getRootCategories($tree);
            $products = $this->products->getFeaturedProducts($tree);

            $catalogGroups = $categories->take(4);

            return compact('catalogGroups', 'slides', 'categories', 'products', 'references', 'announcements');
        }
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

        $products = array_slice($products, 0, app(ProductSettings::class)->featured_limit);

        return compact('slides', 'categories', 'products', 'references', 'announcements');
    }
}
