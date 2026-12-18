@if($slides->isNotEmpty())
<section class="relative bg-ink text-white" aria-label="Ana sayfa slaytları" data-home-slider>
    @foreach($slides as $slide)
        <div id="slayt-{{ $slide->id }}" data-home-slide @if(!$loop->first) hidden @endif class="relative isolate overflow-hidden bg-ink text-white">
            @php($background = $slide->getFirstMedia('background'))
            <picture>
                @if($background?->hasGeneratedConversion('mobile'))
                    <source media="(max-width: 640px)" srcset="{{ $background->getUrl('mobile') }}">
                @endif
                <img src="{{ $background?->getAvailableUrl(['desktop']) ?: asset('images/home/electrical-panel.webp') }}" alt="{{ $slide->image_alt }}" width="1672" height="941" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif class="absolute inset-0 -z-20 h-full w-full object-cover object-[65%_center]" />
            </picture>
            <div class="absolute inset-0 -z-10 bg-ink/85 lg:bg-transparent lg:bg-linear-to-r lg:from-ink lg:via-ink/90 lg:to-ink/15" aria-hidden="true"></div>
            <div class="site-container relative flex min-h-150 items-center py-20 sm:min-h-165 lg:py-28">
                <div class="hero-intro min-w-0 max-w-2xl wrap-anywhere">
                    @if($slide->eyebrow)
                        <p class="mb-7 inline-flex items-center gap-3 text-sm font-medium text-slate-100"><span class="h-px w-8 bg-signal" aria-hidden="true"></span>{{ $general->site_name }} {{ $slide->eyebrow }}</p>
                    @endif
                    <h1 class="max-w-xl text-[clamp(2.8rem,5.3vw,4.65rem)] leading-[1.07] font-semibold tracking-[-0.045em] text-balance">{{ $slide->title ?: $general->site_slogan ?: 'Hayata enerji veren doğru bağlantılar.' }}</h1>
                    @if($slide->description)
                        <p class="mt-7 max-w-lg text-base leading-8 text-slate-200 sm:text-lg">{{ $slide->description }}</p>
                    @endif
                    @if($slide->primary_label || $slide->secondary_label)
                        <div class="mt-9 flex flex-wrap gap-3">
                            @if($slide->primary_label)
                                <x-ui.button :href="$slide->primary_url">{{ $slide->primary_label }}</x-ui.button>
                            @endif
                            @if($slide->secondary_label)
                                <x-ui.button :href="$slide->secondary_url" variant="outline">{{ $slide->secondary_label }}</x-ui.button>
                            @endif
                        </div>
                    @endif
                    <div class="mt-12 flex max-w-lg flex-wrap gap-x-7 gap-y-3 border-t border-white/20 pt-6 text-xs text-slate-100 sm:text-sm">
                        <span class="flex items-center gap-2"><x-ui.icon name="check" class="size-4 text-signal" />İhtiyaca uygun ürün</span>
                        <span class="flex items-center gap-2"><x-ui.icon name="check" class="size-4 text-signal" />Birlikte doğru seçim</span>
                        <span class="flex items-center gap-2"><x-ui.icon name="check" class="size-4 text-signal" />Kolay iletişim</span>
                    </div>
                </div>
                @if($slides->count() === 1)
                    <div class="absolute right-12 bottom-8 hidden items-center gap-3 border-l-2 border-signal pl-4 text-xs leading-5 text-white lg:flex"><span>Doğru malzeme.<br />Sağlam bir başlangıç.</span><x-ui.icon name="bolt" class="size-7 text-signal" /></div>
                @endif
            </div>
        </div>
    @endforeach
    @if($slides->count() > 1)
        <div data-slide-controls hidden class="absolute inset-x-0 bottom-4 site-container flex items-center justify-end gap-3">
            <button type="button" data-move="-1" aria-label="Önceki slayt" class="grid size-11 place-items-center rounded-full border border-white/40 bg-ink/80 hover:bg-electric"><x-ui.icon name="chevron" class="size-5 rotate-180" /></button>
            <span aria-live="polite" aria-atomic="true" class="rounded-full bg-ink/80 px-3 py-2 text-sm tabular-nums"><span data-current>1</span> / {{ $slides->count() }}</span>
            <button type="button" data-move="1" aria-label="Sonraki slayt" class="grid size-11 place-items-center rounded-full border border-white/40 bg-ink/80 hover:bg-electric"><x-ui.icon name="chevron" /></button>
        </div>
    @endif
</section>
@else
    <h1 class="sr-only">{{ $general->site_name }}</h1>
@endif
