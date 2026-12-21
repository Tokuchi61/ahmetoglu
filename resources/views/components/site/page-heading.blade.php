@props(['title', 'description' => null, 'eyebrow' => null, 'links' => [], 'showTitle' => true])
<header data-page-heading class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white wrap-anywhere">
        <nav aria-label="İçerik yolu" class="bg-ink px-4 py-2 text-sm text-slate-200 sm:px-6 [&_:focus-visible]:outline-signal">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 sm:gap-x-3">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-9 items-center gap-2 underline-offset-4 hover:text-white hover:underline"><x-ui.icon name="layers" class="size-4 shrink-0 text-signal" />Ana Sayfa</a></li>
                @foreach($links as $link)
                    <li class="inline-flex min-w-0 items-center gap-2">
                        <x-ui.icon name="chevron" class="size-3 shrink-0 text-slate-400" />
                        <a href="{{ $link['url'] }}" class="inline-flex min-h-9 min-w-0 items-center underline-offset-4 hover:text-white hover:underline">{{ $link['label'] }}</a>
                    </li>
                @endforeach
                <li class="inline-flex min-w-0 items-center gap-2">
                    <x-ui.icon name="chevron" class="size-3 shrink-0 text-slate-400" />
                    <span aria-current="page" class="py-1.5 font-semibold text-white">{{ $title }}</span>
                </li>
            </ol>
        </nav>
        @if($showTitle)
        <div class="border-t border-white/10 bg-white px-5 py-5 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0 max-w-3xl">
                @if($eyebrow)<p class="mb-1 text-xs font-semibold tracking-wide text-electric">{{ $eyebrow }}</p>@endif
                <h1 class="text-2xl leading-tight font-bold tracking-tight text-balance lg:text-[1.75rem]">{{ $title }}</h1>
                @if($description)<p class="mt-2 text-sm leading-6 whitespace-pre-line text-slate-600">{{ $description }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
        </div>
        @endif
    {{ $slot }}
</header>
