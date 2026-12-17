<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    <main id="ana-icerik" class="site-container pt-6 pb-16 wrap-anywhere sm:pt-10">
        @isset($product)
            <x-site.page-heading :title="$product->name" :links="$breadcrumbs" />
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
            <x-site.page-heading :title="$title" :links="$breadcrumbs" :description="$category?->description ?: 'Elektrik malzemelerini keşfedin.'">
                <x-slot:actions>
                    <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-semibold tabular-nums">{{ $products->total() }} ürün</span>
                </x-slot:actions>
                <x-site.catalog-filters :search="$search" :sort="$sort" :sorts="$sorts" :size="$size" :sizes="$sizes" :category="$category" />
            </x-site.page-heading>
            <div class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-9">
                <aside id="kategoriler" class="min-w-0 rounded-xl border border-slate-200">
                    <details open data-categories class="group">
                        <summary class="flex min-h-14 list-none items-center gap-3 border-b border-slate-200 px-5 font-semibold [&::-webkit-details-marker]:hidden">
                            <x-site.icon name="layers" class="size-5 text-electric" /> Kategoriler
                            <x-site.icon name="chevron" class="ml-auto size-4 group-open:rotate-90" />
                        </summary>
                        <nav aria-label="Ürün kategorileri" class="p-2">
                            <a class="catalog-category" href="{{ route('catalog.index', $filters) }}" @if(!$category) aria-current="page" @endif>Tüm ürünler</a>
                            <x-site.category-tree :tree="$tree" :selected="$category" :filters="$filters" />
                            @if($roots->hasPages())
                                <div class="mt-2 flex items-center justify-between gap-2 border-t border-slate-200 pt-2 text-sm">
                                    @if($roots->previousPageUrl())
                                        <a class="page-link" href="{{ $roots->previousPageUrl() }}" aria-label="Önceki kategoriler"><x-site.icon name="chevron" class="size-4 rotate-180" /></a>
                                    @endif
                                    <span class="mx-auto">Kategoriler {{ $roots->currentPage() }} / {{ $roots->lastPage() }}</span>
                                    @if($roots->nextPageUrl())
                                        <a class="page-link" href="{{ $roots->nextPageUrl() }}" aria-label="Sonraki kategoriler"><x-site.icon name="chevron" class="size-4" /></a>
                                    @endif
                                </div>
                            @endif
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
                        <div class="grid gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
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
