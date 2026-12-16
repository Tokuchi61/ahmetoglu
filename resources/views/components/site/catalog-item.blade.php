@props(['product', 'branding'])
<a href="{{ route('catalog.show', $product->slug) }}" class="group min-w-0 border-b border-slate-200 pb-6 wrap-anywhere hover:border-electric">
    @if($image = $product->coverUrl('thumb') ?: $branding->imageUrl('default_product_image'))
        <img src="{{ $image }}" alt="" width="480" height="360" loading="lazy" class="mb-5 aspect-[4/3] w-full rounded-lg bg-mist object-contain p-4">
    @endif
    @if(filled($product->product_code))
        <span class="text-sm font-medium text-electric">{{ $product->product_code }}</span>
    @endif
    <span class="mt-1 block text-xl font-semibold group-hover:text-electric">{{ $product->name }}</span>
    @if(filled($product->short_description))
        <span class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $product->short_description }}</span>
    @endif
</a>
