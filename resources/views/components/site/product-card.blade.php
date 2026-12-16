@props(['product', 'index', 'image' => null])
<article class="group flex h-full flex-col rounded-lg border border-slate-200 bg-white p-4 transition-colors hover:border-electric/40 sm:p-5">
    <div class="flex aspect-[5/4] items-center justify-center overflow-hidden rounded-md bg-mist">
        @if($image)
            <img src="{{ $image }}" alt="{{ $product['name'] }} için temsili ürün görseli" width="400" height="320" loading="lazy" class="h-full w-full object-contain p-5" />
        @else
            <x-site.product-art :type="$product['type']" :uid="'featured-'.$index" class="h-full w-full max-w-72 p-4" />
        @endif
    </div>
    <div class="flex grow flex-col items-start gap-2 pt-5">
        <p class="text-xs font-medium text-electric">{{ $product['category'] }}</p>
        <h3 class="text-lg font-semibold">{{ $product['name'] }}</h3>
        <p class="text-sm leading-6 text-slate-600">{{ $product['detail'] }}</p>
        <a href="#iletisim" class="mt-auto inline-flex min-h-11 items-center gap-2 pt-4 text-sm font-semibold text-ink hover:text-electric" aria-label="{{ $product['name'] }} hakkında bilgi alın">Bilgi alın <x-site.icon class="size-4" /></a>
    </div>
</article>
