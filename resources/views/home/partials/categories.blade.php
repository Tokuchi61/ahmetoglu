<section id="kategoriler" aria-labelledby="categories-title" class="bg-mist py-10 md:py-16">
    <div class="site-container">
        <div class="mb-6 flex flex-col justify-between gap-5 md:flex-row md:items-end">
            <div><p class="mb-3 text-sm font-semibold text-electric">Ürün grupları</p><h2 id="categories-title" class="section-title">İhtiyacınız olan enerji,<br class="hidden sm:block" /> doğru ürünle başlar.</h2></div>
            <p class="max-w-sm text-sm leading-7 text-slate-600">Küçük bir yenilemeden kapsamlı bir projeye, elektrik malzemelerini kullanım alanına göre keşfedin.</p>
        </div>
        <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6 lg:gap-4">
            @foreach($categories as $category)
                <a href="{{ is_array($category) ? '#urunler' : route('category.show', $category->slug) }}" class="group min-w-0 wrap-anywhere flex flex-col items-center rounded-lg border border-slate-200 bg-white px-3 pt-4 pb-5 text-center transition-colors hover:border-electric hover:bg-blue-50/40">
                    @if(!is_array($category) && ($cover = $category->coverUrl('thumb')))
                        <img src="{{ $cover }}" alt="" width="220" height="176" loading="lazy" class="aspect-[5/4] w-full max-w-44 object-contain" />
                    @elseif(is_array($category))
                    <x-product.art :type="$category['type']" :uid="'category-'.$loop->index" class="aspect-[5/4] w-full max-w-44" />
                    @endif
                    <h3 class="mt-3 text-sm leading-5 font-semibold">{{ $category['name'] }}</h3>
                    <span class="mt-3 flex items-center gap-2 text-xs text-slate-500 group-hover:text-electric">Keşfedin<x-ui.icon class="size-3.5" /></span>
                </a>
            @endforeach
        </div>
        @if(is_array($categories))<p class="mt-5 text-xs leading-5 text-slate-500">Ürün grupları ve görseller örnek sunumdur. Güncel ürün ve tedarik bilgisi için bizimle iletişime geçin.</p>@endif
    </div>
</section>
