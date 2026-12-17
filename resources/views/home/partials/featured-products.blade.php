<section id="urunler" aria-labelledby="products-title" class="section-space border-t border-slate-100">
    <div class="site-container">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-5">
            <div><p class="mb-3 text-sm font-semibold text-electric">Ürün seçkisi</p><h2 id="products-title" class="section-title">Projenizin temel parçaları.</h2></div>
            <a href="#iletisim" class="inline-flex min-h-11 items-center gap-3 text-sm font-semibold text-electric">Ürün danışın<x-ui.icon class="size-4" /></a>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($products as $product)
                @if(is_array($product))
                <x-product.sample-card :product="$product" :index="$loop->index" :image="$branding->imageUrl('default_product_image')" />
                @else
                    <x-product.card :product="$product" :branding="$branding" />
                @endif
            @endforeach
        </div>
        @if(is_array($products))<p class="mt-5 text-xs leading-5 text-slate-500">Örnek ürün seçkisidir; satış kataloğu değildir. Model, teknik özellik ve bulunabilirlik bilgisi için bize ulaşın.</p>
        @else
            <a class="mt-5 inline-flex min-h-11 items-center font-semibold text-electric" href="{{ route('product.index') }}">Tüm ürünleri inceleyin →</a>
        @endif
    </div>
</section>
