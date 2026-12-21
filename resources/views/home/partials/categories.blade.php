@if(count($categories))
    <section id="kategoriler" aria-labelledby="categories-title" class="section-space border-t border-blue-100 bg-blue-100/60">
        <div class="site-container">
            <div class="mb-7 flex flex-wrap items-center justify-between gap-4 sm:mb-9">
                <h2 id="categories-title" class="section-title">Ürün grupları</h2>
                <a href="{{ route('product.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-blue-200 bg-white px-3.5 text-sm font-semibold text-electric hover:border-electric">Tüm ürünler <x-ui.icon class="size-4" /></a>
            </div>
            <ul class="grid grid-cols-2 auto-rows-fr gap-3 sm:gap-5 lg:grid-cols-3">
                @foreach($categories as $category)
                    <li class="min-w-0">
                        <a href="{{ is_array($category) ? route('product.index') : route('category.show', $category->slug) }}" class="group grid h-full grid-rows-[auto_1fr] overflow-hidden rounded-xl border border-blue-200 bg-white shadow-sm transition-colors hover:border-electric">
                            <div class="grid h-28 place-items-center bg-white px-3 py-3 sm:h-36 sm:px-6 lg:h-40">
                                @if(!is_array($category) && ($cover = $category->coverUrl('thumb')))
                                    <img src="{{ $cover }}" alt="" width="160" height="100" loading="lazy" class="h-full min-h-0 w-full max-w-44 object-contain" />
                                @elseif(is_array($category))
                                    <x-product.art :type="$category['type']" :uid="'category-'.$loop->index" class="h-full min-h-0 w-full max-w-44" />
                                @else
                                    <span class="grid size-14 place-items-center rounded-xl bg-mist text-electric">
                                        <x-ui.icon name="layers" class="size-7" />
                                    </span>
                                @endif
                            </div>
                            <div class="grid min-h-16 grid-cols-[minmax(0,1fr)_auto] items-center gap-2 border-t border-slate-200 bg-mist px-3 py-2.5 sm:min-h-18 sm:gap-4 sm:px-5">
                                <h3 class="text-sm leading-5 font-semibold wrap-anywhere sm:text-base sm:leading-6">{{ $category['name'] }}</h3>
                                <span class="grid size-8 place-items-center rounded-full bg-white text-electric ring-1 ring-blue-100 group-hover:bg-electric group-hover:text-white sm:size-9">
                                    <x-ui.icon class="size-4" />
                                </span>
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
