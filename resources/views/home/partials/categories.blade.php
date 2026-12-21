@if(count($categories))
    <section id="kategoriler" aria-labelledby="categories-title" class="section-space border-b border-slate-200 bg-mist">
        <div class="site-container grid gap-7 lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)] lg:gap-10">
            <div class="min-w-0 self-center lg:pr-3">
                <div class="mb-4 h-1 w-10 rounded-full bg-signal" aria-hidden="true"></div>
                <h2 id="categories-title" class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">Ürün grupları</h2>
                <a href="{{ route('product.index') }}" class="mt-4 inline-flex min-h-11 items-center gap-3 rounded-md bg-ink px-4 text-sm font-semibold text-white hover:bg-electric">
                    Tüm ürünleri incele <x-ui.icon class="size-4 shrink-0" />
                </a>
            </div>

            <div class="min-w-0">
                <ul class="grid auto-rows-fr gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
                    @foreach($categories as $category)
                        @php
                            $sample = is_array($category);
                            $description = \Illuminate\Support\Str::limit(\App\Services\Seo\SeoService::plain($category['description'] ?? null), 105);
                        @endphp
                        <li @class(['flex min-w-0 bg-white', 'sm:col-span-2' => $loop->last && $loop->odd])>
                            <a href="{{ $sample ? route('product.index') : route('category.show', $category->slug) }}" class="group grid min-h-24 w-full grid-cols-[3.5rem_minmax(0,1fr)_1.25rem] items-center gap-3 p-3 hover:bg-blue-50 focus-visible:-outline-offset-4 xl:grid-cols-[4rem_minmax(0,1fr)_1.25rem] xl:gap-4 xl:p-4">
                                <span class="grid aspect-square min-w-0 place-items-center overflow-hidden rounded-lg bg-mist">
                                    @if(!$sample && ($cover = $category->coverImage()))
                                        <img src="{{ $cover['src'] }}" srcset="{{ $cover['srcset'] }}" sizes="64px" alt="" width="64" height="64" loading="lazy" class="size-full object-contain p-1.5" />
                                    @elseif($sample)
                                        <x-product.art :type="$category['type']" :uid="'category-'.$loop->index" class="size-full" />
                                    @else
                                        <x-ui.icon name="layers" class="size-6 text-electric" />
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-base leading-6 font-semibold wrap-anywhere group-hover:text-electric">{{ $category['name'] }}</h3>
                                    @if(filled($description))
                                        <p class="mt-1 text-sm leading-5 text-slate-600 wrap-anywhere">{{ $description }}</p>
                                    @endif
                                </div>
                                <x-ui.icon name="chevron" class="size-5 text-electric" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if(is_array($categories))
                    <p class="mt-4 text-xs leading-5 text-slate-600">Ürün grupları ve görseller örnek sunumdur. Güncel ürün ve tedarik bilgisi için bizimle iletişime geçin.</p>
                @endif
            </div>
        </div>
    </section>
@endif
