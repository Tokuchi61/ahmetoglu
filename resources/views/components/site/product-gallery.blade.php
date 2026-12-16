@props(['product', 'fallback'])
@php
    $slides = $product->getMedia('gallery')->map(fn ($media): array => [
        'thumb' => $media->getAvailableUrl(['thumb']),
        'detail' => $media->getAvailableUrl(['detail']),
        'full' => $media->getUrl(),
    ])->values();
    if ($slides->isEmpty() && $fallback) {
        $slides->push(['thumb' => $fallback, 'detail' => $fallback, 'full' => $fallback]);
    }
@endphp
@if($slides->isNotEmpty())
    <section data-gallery aria-label="Ürün galerisi" class="min-w-0">
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-mist">
            <a href="{{ $slides[0]['full'] }}" data-gallery-open class="group block cursor-zoom-in focus-visible:-outline-offset-4" aria-label="Ürün görselini büyüt">
                <img data-gallery-main src="{{ $slides[0]['detail'] }}" alt="{{ $product->name }}" width="700" height="550" fetchpriority="high" class="aspect-[14/11] w-full object-contain">
                <span class="absolute right-4 bottom-4 flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold shadow-sm group-hover:text-electric">
                    <x-site.icon name="expand" class="size-4" /> Büyüt
                </span>
            </a>
            <span data-counter aria-live="polite" class="absolute bottom-4 left-4 rounded-full bg-ink/90 px-3 py-1.5 text-sm text-white">1 / {{ $slides->count() }}</span>
        </div>
        @if($slides->count() > 1)
            <div data-thumbs class="gallery-strip">
                @foreach($slides as $slide)
                    <a href="{{ $slide['detail'] }}" data-slide="{{ $loop->index }}" data-full="{{ $slide['full'] }}" class="gallery-thumb" aria-current="{{ $loop->first ? 'true' : 'false' }}">
                        <img src="{{ $slide['thumb'] }}" width="88" height="88" alt="{{ $product->name }} · {{ $loop->iteration }}. görsel" class="size-full rounded-md object-contain">
                    </a>
                @endforeach
            </div>
        @endif
        <dialog data-viewer aria-label="{{ $product->name }} büyük görseller" class="fixed inset-0 m-auto h-dvh max-h-none w-full max-w-none bg-ink text-white backdrop:bg-ink">
            <div class="flex h-full flex-col gap-3 p-3 sm:p-5">
                <div class="flex items-center gap-3">
                    <p class="min-w-0 flex-1 truncate font-semibold">{{ $product->name }}</p>
                    <span data-counter aria-live="polite" class="text-sm tabular-nums"></span>
                    <button type="button" data-close autofocus class="gallery-control" aria-label="Kapat"><x-site.icon name="close" class="size-6" /></button>
                </div>
                <div class="relative min-h-0 flex-1">
                    <div data-stage class="h-full overflow-auto rounded-xl bg-white">
                        <img data-large alt="{{ $product->name }}" class="size-full cursor-zoom-in object-contain">
                    </div>
                    @if($slides->count() > 1)
                        <button type="button" class="gallery-control absolute top-1/2 left-2 -translate-y-1/2 sm:left-5" data-step="-1" aria-label="Önceki görsel"><x-site.icon name="chevron" class="size-6 rotate-180" /></button>
                        <button type="button" class="gallery-control absolute top-1/2 right-2 -translate-y-1/2 sm:right-5" data-step="1" aria-label="Sonraki görsel"><x-site.icon name="chevron" class="size-6" /></button>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <div data-viewer-thumbs class="gallery-strip min-w-0 flex-1"></div>
                    <button type="button" data-zoom aria-pressed="false" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-md border border-white/40 px-3 text-sm font-semibold hover:bg-white/10">
                        <x-site.icon name="search" class="size-4" /><span>Yakınlaştır</span>
                    </button>
                </div>
            </div>
        </dialog>
    </section>
@else
    <div class="grid aspect-[14/11] place-content-center justify-items-center gap-3 rounded-xl bg-mist text-slate-500">
        <x-site.icon name="box" class="size-12" /> Görsel bulunmuyor
    </div>
@endif
