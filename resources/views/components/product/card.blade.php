@props(['product', 'branding', 'priority' => false])
<a href="{{ route('product.show', $product->slug) }}" class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white wrap-anywhere transition-shadow hover:border-electric/50 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric">
    <div class="relative grid aspect-[4/3] place-items-center overflow-hidden border-b border-slate-200 bg-mist">
        @if($image = $product->coverUrl('thumb') ?: $branding->imageUrl('default_product_image'))
            <img src="{{ $image }}" alt="" width="480" height="360" @if($priority) loading="eager" fetchpriority="high" @else loading="lazy" @endif class="absolute inset-0 size-full object-contain p-3 transition-transform duration-300 motion-safe:group-hover:scale-105">
        @else
            <x-ui.icon name="box" class="size-14 text-slate-400" />
        @endif
        @if($product->is_featured)
            <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-md bg-ink px-2.5 py-1.5 text-xs font-semibold text-white">
                <x-ui.icon name="bolt" class="size-3.5 text-signal" /> Öne çıkan
            </span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-4 sm:p-5">
        @if(app(\App\Settings\ProductSettings::class)->show_code && filled($product->product_code))
            <span class="mb-2 self-start rounded-md bg-mist px-2 py-1 text-xs font-medium text-slate-600">{{ $product->product_code }}</span>
        @endif
        <h3 class="text-base leading-6 font-semibold tracking-tight sm:text-lg group-hover:text-electric">{{ $product->name }}</h3>
        @php($summary = $product->cardSummary())
        @if(filled($summary))
            <span class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $summary }}</span>
        @endif
        <span class="mt-auto pt-4">
            <span class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3 text-sm font-semibold text-electric">
                Ürünü incele
                <span class="grid size-8 place-items-center rounded-full bg-blue-50 transition-colors group-hover:bg-electric group-hover:text-white">
                    <x-ui.icon class="size-4" />
                </span>
            </span>
        </span>
    </div>
</a>
