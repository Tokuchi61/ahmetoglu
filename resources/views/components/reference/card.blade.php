@props(['reference', 'heading' => 'h2'])
<article class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-md bg-mist">
            @if($reference->logo)
                <img src="{{ Storage::disk('public')->url($reference->logo) }}" alt="" width="56" height="56" loading="lazy" class="size-full object-contain p-1.5">
            @else
                <x-ui.icon name="layers" class="size-6 text-electric" />
            @endif
        </span>
        <{{ $heading }} class="min-w-0 text-base font-semibold leading-6 wrap-anywhere">{{ $reference->name }}</{{ $heading }}>
    </div>
    @if($reference->description)
        <p class="mt-4 text-sm leading-6 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $reference->description }}</p>
    @endif
    @if(filter_var($reference->website, FILTER_VALIDATE_URL) && in_array(parse_url($reference->website, PHP_URL_SCHEME), ['http', 'https'], true))
        <div class="mt-auto pt-4">
            <a class="inline-flex min-h-11 items-center gap-2 border-t border-slate-200 pt-1 text-sm font-semibold text-electric hover:underline" href="{{ $reference->website }}" target="_blank" rel="noopener noreferrer">Firma internet sitesi <x-ui.icon class="size-4 shrink-0" /><span class="sr-only"> (yeni sekmede açılır)</span></a>
        </div>
    @endif
</article>
