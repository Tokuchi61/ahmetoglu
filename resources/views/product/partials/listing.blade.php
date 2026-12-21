<x-site.page-heading :title="$title" :links="$breadcrumbs" :description="$category?->description ?: 'Elektrik malzemelerini keşfedin.'">
    @include('product.partials.filters')
</x-site.page-heading>
<section aria-label="Ürün kataloğu" class="grid items-start gap-5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-5 lg:grid-cols-[18rem_minmax(0,1fr)] lg:gap-6 lg:p-6 xl:grid-cols-[20rem_minmax(0,1fr)]">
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
                <div class="mt-5 border-t border-slate-200 pt-4">
                    {{ $products->onEachSide(1)->links('components.ui.pagination') }}
                </div>
            @endif
        @endif
    </section>
</section>
