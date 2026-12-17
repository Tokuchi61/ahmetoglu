<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Slide;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $slides = Slide::where('is_active', true)->with('media')->orderBy('sort_order')->orderBy('id')->get();

        if (Category::withTrashed()->exists()) {
            $categories = Category::where('is_active', true)->whereNull('parent_id')->with('media')->orderBy('sort_order')->limit(6)->get();
            $products = Product::publiclyVisible()->with('media')->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();

            return view('home', compact('slides', 'categories', 'products'));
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

        return view('home', compact('slides', 'categories', 'products'));
    }
}
