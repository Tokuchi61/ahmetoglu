<section id="urunler" aria-labelledby="products-title" class="border-t border-slate-200 bg-white py-12 md:py-18">
    <div class="site-container">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div><h2 id="products-title" class="section-title">Ürün seçkisi</h2><p class="mt-2 text-sm text-slate-600">Projenizin temel parçaları.</p></div>
            @unless(is_array($products))
                <a class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline" href="{{ route('product.index') }}">Tüm ürünleri inceleyin <x-ui.icon class="size-4" /></a>
            @endunless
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
        @endif
    </div>
</section>
