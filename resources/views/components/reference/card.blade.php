@props(['reference', 'heading' => 'h2', 'featured' => false])
@php($hasWebsite = filter_var($reference->website, FILTER_VALIDATE_URL) && in_array(parse_url($reference->website, PHP_URL_SCHEME), ['http', 'https'], true))
@php($logoImage = $reference->logoSources())
@if($featured)
    <article class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white px-4 text-ink sm:px-5">
        <div class="grid h-45 min-w-0 place-items-center border-b border-slate-100 py-2 sm:h-52">
            @if($reference->logo)
                <img src="{{ $logoImage['src'] }}" srcset="{{ $logoImage['srcset'] }}" sizes="(min-width: 1024px) 360px, 80vw" alt="" width="360" height="192" loading="lazy" class="block h-41 min-w-0 w-full object-contain sm:h-48">
            @else
                <span class="grid size-16 place-items-center rounded-xl bg-mist text-2xl font-semibold text-ink" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(ltrim($reference->name), 0, 1)) }}</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col pt-4 pb-3">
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
@else
<article class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-md bg-mist">
            @if($reference->logo)
                <img src="{{ $logoImage['src'] }}" srcset="{{ $logoImage['srcset'] }}" sizes="56px" alt="" width="56" height="56" loading="lazy" class="size-full object-contain p-1.5">
            @else
                <x-ui.icon name="layers" class="size-6 text-electric" />
            @endif
        </span>
        <{{ $heading }} class="min-w-0 text-base font-semibold leading-6 wrap-anywhere">{{ $reference->name }}</{{ $heading }}>
    </div>
    @if($reference->description)
        <p class="mt-4 text-sm leading-6 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $reference->description }}</p>
    @endif
    @if($hasWebsite)
        <div class="mt-auto pt-4">
            <a class="inline-flex min-h-11 items-center gap-2 border-t border-slate-200 pt-1 text-sm font-semibold text-electric hover:underline" href="{{ $reference->website }}" target="_blank" rel="noopener noreferrer">Firma internet sitesi <x-ui.icon class="size-4 shrink-0" /><span class="sr-only"> (yeni sekmede açılır)</span></a>
        </div>
    @endif
</article>
@endif
