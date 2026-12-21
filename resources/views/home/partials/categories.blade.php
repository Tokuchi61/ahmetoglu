@if(count($categories))
    <section id="kategoriler" aria-labelledby="categories-title" class="bg-mist py-12 md:py-18">
        <div class="site-container">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="categories-title" class="section-title">Ürün grupları</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Elektrik malzemelerini kullanım alanına göre inceleyin.</p>
                </div>
                <a href="{{ route('product.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">Tüm ürünler <x-ui.icon class="size-4" /></a>
            </div>
            <ul class="grid gap-px rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($categories as $category)
                    <li class="min-w-0 rounded-lg bg-white">
                        <a href="{{ is_array($category) ? '#urunler' : route('category.show', $category->slug) }}" class="group flex min-h-28 items-center gap-4 rounded-lg p-4 hover:bg-blue-50/60">
                            <span class="grid size-18 shrink-0 place-items-center overflow-hidden rounded-md bg-mist">
                                @if(!is_array($category) && ($cover = $category->coverUrl('thumb')))
                                    <img src="{{ $cover }}" alt="" width="72" height="72" loading="lazy" class="size-full object-contain p-1" />
                                @elseif(is_array($category))
                                    <x-product.art :type="$category['type']" :uid="'category-'.$loop->index" class="size-full" />
                                @else
                                    <x-ui.icon name="layers" class="size-7 text-electric" />
                                @endif
                            </span>
                            <h3 class="min-w-0 flex-1 text-sm leading-5 font-semibold wrap-anywhere sm:text-base">{{ $category['name'] }}</h3>
                            <x-ui.icon name="chevron" class="size-4 shrink-0 text-electric" />
                        </a>
                    </li>
                @endforeach
            </ul>
            @if(is_array($categories))
                <p class="mt-5 text-xs leading-5 text-slate-600">Ürün grupları ve görseller örnek sunumdur. Güncel ürün ve tedarik bilgisi için bizimle iletişime geçin.</p>
            @endif
        </div>
    </section>
@endif
