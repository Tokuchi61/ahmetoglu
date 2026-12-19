@props(['title', 'description' => null, 'eyebrow' => null, 'links' => [], 'showTitle' => true])
<header data-page-heading class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white wrap-anywhere">
    <div class="site-panel-gradient px-5 py-4 sm:px-6">
        <nav aria-label="İçerik yolu" class="{{ $showTitle ? 'mb-2 ' : '' }}text-xs text-slate-600">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-6 items-center hover:text-electric hover:underline">Ana Sayfa</a></li>
                @foreach($links as $link)
                    <li class="inline-flex min-w-0 items-center gap-2">
                        <span aria-hidden="true" class="text-slate-400">/</span>
                        <a href="{{ $link['url'] }}" class="inline-flex min-h-6 min-w-0 items-center hover:text-electric hover:underline">{{ $link['label'] }}</a>
                    </li>
                @endforeach
                <li class="inline-flex min-w-0 items-center gap-2">
                    <span aria-hidden="true" class="text-slate-400">/</span>
                    <span aria-current="page" class="font-medium text-ink">{{ $title }}</span>
                </li>
            </ol>
        </nav>
        @if($showTitle)
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0 max-w-3xl">
                @if($eyebrow)<p class="mb-1 text-xs font-semibold tracking-wide text-electric">{{ $eyebrow }}</p>@endif
                <h1 class="text-2xl leading-tight font-bold tracking-tight text-balance lg:text-[1.75rem]">{{ $title }}</h1>
                @if($description)<p class="mt-2 text-sm leading-6 whitespace-pre-line text-slate-600">{{ $description }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
        @endif
    </div>
    {{ $slot }}
</header>
