@props(['product', 'branding', 'priority' => false])
@php($cardImage = $product->coverImage() ?? (method_exists($branding, 'imageSources') ? $branding->imageSources('default_product_image') : null))
<a href="{{ route('product.show', $product->slug) }}" data-product-card title="{{ $product->name }}" aria-label="{{ $product->name }} ürününü incele" class="group flex min-w-0 flex-col overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 wrap-anywhere transition-shadow hover:shadow-md hover:ring-electric/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric">
    <div class="relative grid aspect-square shrink-0 place-items-center overflow-hidden rounded-t-xl border-b border-slate-200 bg-slate-50">
        @if($image = $cardImage['src'] ?? $branding->imageUrl('default_product_image'))
            <img src="{{ $image }}" @if($cardImage['srcset'] ?? null) srcset="{{ $cardImage['srcset'] }}" sizes="(min-width: 1280px) 240px, (min-width: 640px) 220px, 100vw" @endif alt="" width="{{ $cardImage['width'] ?? 480 }}" height="{{ $cardImage['height'] ?? 480 }}" @if($priority) loading="eager" fetchpriority="high" @else loading="lazy" @endif class="absolute inset-0 size-full object-contain">
        @else
            <x-ui.icon name="box" class="size-14 text-slate-400" />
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
