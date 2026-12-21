@if(count($categories))
    <section id="kategoriler" aria-labelledby="categories-title" class="bg-mist py-12 md:py-18">
        <div class="site-container">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <h2 id="categories-title" class="section-title">Ürün grupları</h2>
                <a href="{{ route('product.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">Tüm ürünler <x-ui.icon class="size-4" /></a>
            </div>
            <ul class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
                @foreach($categories as $category)
                    <li class="min-w-0">
                        <a href="{{ is_array($category) ? route('product.index') : route('category.show', $category->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white hover:border-electric">
                            <div class="grid aspect-[2/1] place-items-center bg-blue-50/70 p-3 sm:p-5">
                                @if(!is_array($category) && ($cover = $category->coverUrl('thumb')))
                                    <img src="{{ $cover }}" alt="" width="160" height="100" loading="lazy" class="aspect-[8/5] w-full max-w-36 object-contain" />
                                @elseif(is_array($category))
                                    <x-product.art :type="$category['type']" :uid="'category-'.$loop->index" class="aspect-[8/5] w-full max-w-36" />
                                @else
                                    <x-ui.icon name="layers" class="size-9 text-electric" />
                                @endif
                            </div>
                            <div class="flex flex-1 items-center justify-between gap-2 border-t border-slate-100 p-3 sm:p-5">
                                <h3 class="min-w-0 text-sm font-semibold wrap-anywhere sm:text-base">{{ $category['name'] }}</h3>
                                <x-ui.icon class="size-4 shrink-0 text-electric" />
                            </div>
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
