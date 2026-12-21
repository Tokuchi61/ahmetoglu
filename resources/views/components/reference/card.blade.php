@props(['reference', 'heading' => 'h2', 'featured' => false])
@php($hasWebsite = filter_var($reference->website, FILTER_VALIDATE_URL) && in_array(parse_url($reference->website, PHP_URL_SCHEME), ['http', 'https'], true))
@php($logoImage = $reference->logoSources())

<article class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-ink">
    <div class="relative grid aspect-square min-w-0 shrink-0 place-items-center border-b border-slate-100 bg-white">
        @if($reference->logo)
            <img src="{{ $logoImage['src'] }}" srcset="{{ $logoImage['srcset'] }}" sizes="{{ $featured ? '(min-width: 1024px) 320px, 80vw' : '(min-width: 1024px) 360px, (min-width: 640px) 45vw, 90vw' }}" alt="" width="{{ $logoImage['width'] ?: 360 }}" height="{{ $logoImage['height'] ?: 270 }}" loading="lazy" class="absolute inset-0 size-full object-contain object-center">
        @else
            <span class="grid size-16 place-items-center rounded-xl bg-mist text-2xl font-semibold text-ink" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(ltrim($reference->name), 0, 1)) }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-4">
        <{{ $heading }} class="text-lg font-semibold leading-6 wrap-anywhere">{{ $reference->name }}</{{ $heading }}>
        @if(filled($reference->description))
            <p class="mt-2 text-sm leading-6 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $reference->description }}</p>
        @endif
        @if($hasWebsite)
            <div class="mt-auto pt-3">
                <a href="{{ $reference->website }}" target="_blank" rel="noopener noreferrer" class="relative flex min-h-11 items-center justify-between gap-2 border-t border-slate-200 text-sm font-semibold text-electric hover:underline">
                    Firma internet sitesi <x-ui.icon class="size-4 shrink-0" /><span class="sr-only"> (yeni sekmede açılır)</span>
                </a>
            </div>
        @endif
    </div>
</article>
