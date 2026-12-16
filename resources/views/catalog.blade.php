<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    <main id="ana-icerik" class="site-container pb-16 wrap-anywhere">
        <nav aria-label="İçerik yolu" class="flex flex-wrap items-center gap-2 py-5 text-sm text-slate-600 sm:py-7">
            <a href="{{ route('home') }}" class="py-2 hover:text-electric">Ana Sayfa</a>
            <x-site.icon name="chevron" class="size-3" />
            @if(isset($product) || isset($category))
                <a href="{{ route('catalog.index') }}" class="py-2 hover:text-electric">Ürünler</a>
                <x-site.icon name="chevron" class="size-3" />
            @endif
            @if(isset($product) && $categories->isNotEmpty())
                <a href="{{ route('catalog.index', $categories->first()->slug) }}" class="py-2 hover:text-electric">{{ $categories->first()->name }}</a>
                <x-site.icon name="chevron" class="size-3" />
            @endif
            <span aria-current="page" class="font-medium text-ink">{{ $product->name ?? $title }}</span>
        </nav>

        @isset($product)
            <x-site.product-details :product="$product" :categories="$categories" :content="$content" :branding="$branding" />
            @if($products->isNotEmpty())
                <h2 class="mt-14 mb-7 text-2xl font-semibold">İlgili ürünler</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($products as $item)
                        <x-site.catalog-item :product="$item" :branding="$branding" />
                    @endforeach
                </div>
            @endif
        @else
            <div class="mb-7 flex flex-wrap items-center gap-x-5 gap-y-3">
                <h1 class="section-title">{{ $title }}</h1>
                <span class="rounded-full bg-mist px-3 py-1.5 text-sm font-semibold tabular-nums">{{ $products->total() }} ürün</span>
            </div>
            @if($category?->description)<p class="mb-7 max-w-3xl leading-7 text-slate-600">{{ $category->description }}</p>@endif
            <x-site.catalog-filters :search="$search" :sort="$sort" :sorts="$sorts" :size="$size" :sizes="$sizes" :category="$category" />
            <div class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-9">
                <aside class="min-w-0 rounded-xl border border-slate-200">
                    <details open data-categories class="group">
                        <summary class="flex min-h-14 list-none items-center gap-3 border-b border-slate-200 px-5 font-semibold [&::-webkit-details-marker]:hidden">
                            <x-site.icon name="layers" class="size-5 text-electric" /> Kategoriler
                            <x-site.icon name="chevron" class="ml-auto size-4 group-open:rotate-90" />
                        </summary>
                        <nav aria-label="Ürün kategorileri" class="p-2">
                            <a class="catalog-category" href="{{ route('catalog.index', $filters) }}" @if(!$category) aria-current="page" @endif>Tüm ürünler</a>
                            <x-site.category-tree :tree="$tree" :selected="$category" :filters="$filters" />
                        </nav>
                    </details>
                </aside>
                <section aria-label="Ürün listesi" class="min-w-0">
                    @if($products->isEmpty())
                        <div class="rounded-xl bg-mist px-6 py-14 text-center">
                            <h2 class="text-xl font-semibold">Ürün bulunamadı</h2>
                            <p class="mt-2 text-slate-600">Başka bir ürün adı veya koduyla aramayı deneyin.</p>
                            <x-site.button :href="route('catalog.index')" class="mt-6">Tüm ürünler</x-site.button>
                        </div>
                    @else
                        <div class="grid gap-x-5 gap-y-8 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                            @foreach($products as $item)
                                <x-site.catalog-item :product="$item" :branding="$branding" />
                            @endforeach
                        </div>
                        {{ $products->onEachSide(1)->links('components.site.catalog-pagination') }}
                    @endif
                </section>
            </div>
        @endisset
    </main>
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" />
</x-site.layout>
