<x-site.page-heading :title="$title" :links="$breadcrumbs" :description="$category?->description ?: 'Elektrik malzemelerini keşfedin.'">
    <x-slot:actions>
        <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-semibold tabular-nums">{{ $products->total() }} ürün</span>
    </x-slot:actions>
    @include('product.partials.filters')
</x-site.page-heading>
<section aria-label="Ürün kataloğu" class="grid items-start gap-5 rounded-2xl border border-slate-200 site-panel-gradient p-3 shadow-sm sm:p-5 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-7 lg:p-6">
    @include('category.partials.sidebar')
    <section aria-label="Ürün listesi" class="min-w-0">
        @if($products->isEmpty())
            <div class="rounded-xl bg-mist px-6 py-14 text-center">
                <h2 class="text-xl font-semibold">Ürün bulunamadı</h2>
                <p class="mt-2 text-slate-600">Başka bir ürün adı veya koduyla aramayı deneyin.</p>
                <x-ui.button :href="route('product.index')" class="mt-6">Tüm ürünler</x-ui.button>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                @foreach($products as $item)
                    <x-product.card :product="$item" :branding="$branding" :priority="$loop->first" />
                @endforeach
            </div>
            @if($products->hasPages())
                <div class="mt-6 border-t border-slate-200 pt-1">
                    {{ $products->onEachSide(1)->links('components.ui.pagination') }}
                </div>
            @endif
        @endif
    </section>
</section>
