@if($products->isNotEmpty())
    <section aria-labelledby="related-products-title" class="mt-10 rounded-2xl border border-blue-100 bg-blue-50 p-4 sm:p-6 lg:mt-12">
    <h2 id="related-products-title" class="mb-5 text-2xl font-semibold">Benzer ürünler</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($products as $item)
            <x-product.card :product="$item" :branding="$branding" />
        @endforeach
    </div>
    </section>
@endif
