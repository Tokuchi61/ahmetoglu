@props(['product', 'branding', 'priority' => false])
@php($cardImage = $product->coverImage() ?? (method_exists($branding, 'imageSources') ? $branding->imageSources('default_product_image') : null))
<a href="{{ route('product.show', $product->slug) }}" data-product-card title="{{ $product->name }}" aria-label="{{ $product->name }} ürününü incele" class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white wrap-anywhere transition-shadow hover:border-electric/50 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric">
    <div class="relative grid h-32 shrink-0 sm:h-36 xl:h-40 place-items-center overflow-hidden border-b border-slate-200 bg-slate-50">
        @if($image = $cardImage['src'] ?? $branding->imageUrl('default_product_image'))
            <img src="{{ $image }}" @if($cardImage['srcset'] ?? null) srcset="{{ $cardImage['srcset'] }}" sizes="(min-width: 1280px) 240px, (min-width: 640px) 220px, 50vw" @endif alt="" width="{{ $cardImage['width'] ?? 480 }}" height="{{ $cardImage['height'] ?? 360 }}" @if($priority) loading="eager" fetchpriority="high" @else loading="lazy" @endif class="absolute inset-0 size-full object-contain transition-transform duration-300 motion-safe:group-hover:scale-105">
        @else
            <x-ui.icon name="box" class="size-14 text-slate-400" />
        @endif
        @if($product->is_featured)
            <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-md bg-ink px-2.5 py-1.5 text-xs font-semibold text-white">
                <x-ui.icon name="bolt" class="size-3.5 text-signal" /> Öne çıkan
            </span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-3 sm:p-3.5">
        <h3 class="h-10 line-clamp-2 text-base leading-5 font-semibold tracking-tight group-hover:text-electric">{{ $product->name }}</h3>
        <span class="mt-auto pt-2">
            <span data-product-card-link class="flex min-h-9 items-center justify-between gap-2 border-t border-slate-100 pt-1.5 text-sm font-semibold text-electric">
                Ürünü incele
                <span class="grid size-7 place-items-center rounded-full bg-blue-50 transition-colors group-hover:bg-electric group-hover:text-white">
                    <x-ui.icon class="size-4" />
                </span>
            </span>
        </span>
    </div>
</a>
