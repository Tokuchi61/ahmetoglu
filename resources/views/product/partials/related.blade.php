@if($products->isNotEmpty())
    <section aria-labelledby="related-products-title" class="mt-10 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 lg:mt-12">
    <h2 id="related-products-title" class="mb-5 flex items-center gap-3 text-2xl font-semibold">
        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-mist text-electric"><x-ui.icon name="layers" class="size-5" /></span>
        Benzer ürünler
    </h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($products as $item)
            <x-product.card :product="$item" :branding="$branding" />
        @endforeach
    </div>
    </section>
@endif
