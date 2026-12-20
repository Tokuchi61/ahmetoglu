@if($products->isNotEmpty())
    <h2 class="mt-14 mb-7 text-2xl font-semibold">Benzer ürünler</h2>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($products as $item)
            <x-product.card :product="$item" :branding="$branding" />
        @endforeach
    </div>
@endif
