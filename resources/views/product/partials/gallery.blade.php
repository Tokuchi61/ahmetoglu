@php
    $slides = $product->getMedia('gallery')->map(function ($media) use ($product): array {
        $images = app(\App\Services\ResponsiveImageService::class);
        $detail = $images->forMedia($media, 'product-gallery');
        $preview = $images->forMedia($media, 'product-preview');
        return [
            'alt' => $media->getCustomProperty('alt') ?: $product->name,
            'thumb' => $preview['src'],
            'thumb_srcset' => $preview['srcset'],
            'detail' => $detail['src'],
            'srcset' => $detail['srcset'],
            'width' => $detail['width'] ?: 700,
            'height' => $detail['height'] ?: 550,
            'full' => $media->getUrl(),
        ];
    })->values();
    if ($slides->isEmpty() && $fallback) {
        $slides->push(['alt' => $product->name, 'srcset' => '', 'thumb' => $fallback, 'detail' => $fallback, 'full' => $fallback, 'width' => 700, 'height' => 550]);
    }
@endphp
@if($slides->isNotEmpty())
    <section data-gallery aria-label="Ürün galerisi" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
        <div class="relative aspect-square overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
            <a href="{{ $slides[0]['full'] }}" data-gallery-open class="group absolute inset-0 block cursor-zoom-in focus-visible:-outline-offset-4" aria-label="Ürün görselini büyüt">
                <img data-gallery-main sizes="{{ $gallerySizes }}" @if($slides[0]['srcset']) srcset="{{ $slides[0]['srcset'] }}" @endif src="{{ $slides[0]['detail'] }}" alt="{{ $slides[0]['alt'] }}" width="{{ $slides[0]['width'] }}" height="{{ $slides[0]['height'] }}" fetchpriority="high" class="size-full object-contain object-center">
                <span class="absolute right-4 bottom-4 flex min-h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold shadow-sm group-hover:text-electric">
                    <x-ui.icon name="expand" class="size-4" /> Büyüt
                </span>
            </a>
            <span data-counter aria-live="polite" class="absolute bottom-4 left-4 rounded-full bg-ink/90 px-3 py-1.5 text-sm text-white">1 / {{ $slides->count() }}</span>
        </div>
        @if($slides->count() > 1)
            <div class="mt-3 flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-2">
                <button type="button" data-step="-1" class="gallery-control" aria-label="Önceki görsel"><x-ui.icon name="chevron" class="size-4 rotate-180" /></button>
                <div data-thumbs class="gallery-strip min-w-0 flex-1">
                @foreach($slides as $slide)
                    <a href="{{ $slide['detail'] }}" data-slide="{{ $loop->index }}" data-full="{{ $slide['full'] }}" data-srcset="{{ $slide['srcset'] }}" data-width="{{ $slide['width'] }}" data-height="{{ $slide['height'] }}" class="gallery-thumb" style="--preview-ratio: {{ $slide['width'] }} / {{ $slide['height'] }}" aria-current="{{ $loop->first ? 'true' : 'false' }}">
                        <img loading="lazy" @if($slide['thumb_srcset'] ?? '') srcset="{{ $slide['thumb_srcset'] }}" sizes="{{ (int) ceil(80 * $slide['width'] / $slide['height']) }}px" @endif src="{{ $slide['thumb'] }}" width="{{ $slide['width'] }}" height="{{ $slide['height'] }}" alt="{{ $slide['alt'] }}" class="size-full object-contain">
                    </a>
                @endforeach
                </div>
                <button type="button" data-step="1" class="gallery-control" aria-label="Sonraki görsel"><x-ui.icon name="chevron" class="size-4" /></button>
            </div>
        @endif
        <dialog data-viewer aria-label="{{ $product->name }} — Büyütülmüş görsel" aria-describedby="gallery-help"
            class="fixed inset-0 m-auto max-h-[95dvh] w-[calc(100%-2rem)] max-w-5xl overflow-auto border-0 bg-transparent p-2 text-white backdrop:bg-slate-950/95 sm:p-4">
            <p id="gallery-help" class="sr-only">Sol ve sağ ok tuşlarıyla gezinebilir, Escape ile kapatabilirsiniz.</p>
            <div class="mx-auto mb-3 flex max-w-3xl flex-wrap items-center gap-2 rounded-xl border border-white/15 bg-slate-950/75 p-2 sm:gap-3">
                <p class="min-w-0 flex-1 text-sm font-semibold max-[350px]:sr-only">Ürün görseli</p>
                <span data-counter aria-live="polite" class="mr-auto text-sm text-slate-200 tabular-nums"></span>
                <button type="button" data-zoom aria-pressed="false" class="gallery-action">
                    <x-ui.icon name="search" class="size-4" /><span class="max-sm:sr-only">Yakınlaştır</span>
                </button>
                <button type="button" data-close autofocus class="gallery-action">Kapat <x-ui.icon name="close" class="size-4" /></button>
            </div>
            <div class="relative">
                <div data-stage aria-busy="false" class="overflow-auto">
                    <p data-image-loading role="status" hidden class="py-8 text-center text-sm text-slate-200">Görsel yükleniyor…</p>
                    <img data-large alt="{{ $slides[0]['alt'] }}" class="h-auto w-auto max-w-full cursor-zoom-in object-contain">
                    <div data-image-error role="alert" hidden class="py-8 text-center text-sm"><p>Görsel yüklenemedi.</p><button data-image-retry type="button" class="gallery-action mt-3">Tekrar dene</button></div>
                </div>
            </div>
            @if($slides->count() > 1)
                <div class="mx-auto mt-3 flex w-fit max-w-full items-center gap-2 rounded-xl border border-white/15 bg-slate-950/75 px-2">
                    <button type="button" data-step="-1" class="gallery-control" aria-label="Önceki büyük görsel"><x-ui.icon name="chevron" class="size-4 rotate-180" /></button>
                    <div data-viewer-thumbs aria-label="Büyük görsel seçimi" class="gallery-strip min-w-0 max-w-[22rem]"></div>
                    <button type="button" data-step="1" class="gallery-control" aria-label="Sonraki büyük görsel"><x-ui.icon name="chevron" class="size-4" /></button>
                </div>
            @else
                <div data-viewer-thumbs hidden></div>
            @endif
        </dialog>
    </section>
@else
    <div class="grid aspect-[14/11] place-content-center justify-items-center gap-3 rounded-xl bg-mist text-slate-500">
        <x-ui.icon name="box" class="size-12" /> Görsel bulunmuyor
    </div>
@endif
