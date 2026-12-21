@props(['general', 'branding', 'navigationPages' => []])
@php
    $links = [
        ['label' => 'Ana Sayfa', 'url' => route('home'), 'current' => request()->routeIs('home')],
        ['label' => 'Ürünler', 'url' => route('product.index'), 'current' => request()->routeIs('product.*', 'category.show')],
    ];
    foreach ($navigationPages as $page) {
        $links[] = [
            'label' => $page->title,
            'url' => route('page.show', $page->slug),
            'current' => request()->routeIs('page.show') && request()->route('slug') === $page->slug,
        ];
    }
    $links[] = ['label' => 'Kataloglar', 'url' => route('catalog.index'), 'current' => request()->routeIs('catalog.*')];
    $links[] = ['label' => 'Referanslar', 'url' => route('reference.index'), 'current' => request()->routeIs('reference.*')];
    $links[] = ['label' => 'İletişim', 'url' => route('contact.show'), 'current' => request()->routeIs('contact.show')];
@endphp
<header class="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-sm">
    <div class="site-container flex min-h-22 items-center justify-between gap-4 py-2.5 lg:gap-6">
        <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('site_logo')" :image="method_exists($branding, 'imageSources') ? $branding->imageSources('site_logo') : null" class="min-w-0 max-w-[calc(100%-6.5rem)] lg:max-w-72" />
        <nav aria-label="Ana menü" class="hidden min-w-0 flex-1 lg:block">
            <ul class="flex flex-wrap items-center justify-end gap-x-2 gap-y-1 text-sm font-semibold xl:gap-x-4">
                @foreach($links as $link)
                    <li>
                        <a href="{{ $link['url'] }}" @if($link['current']) aria-current="page" @endif class="inline-flex min-h-11 max-w-44 items-center border-b-2 border-transparent px-2.5 py-2 wrap-anywhere text-slate-700 transition-colors hover:border-slate-300 hover:text-electric aria-[current=page]:border-electric aria-[current=page]:text-electric">
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <details class="group lg:hidden" data-mobile-menu data-site-menu>
            <summary class="flex min-h-11 min-w-11 list-none items-center justify-center gap-2 rounded-md bg-mist px-3 text-sm font-semibold hover:bg-blue-50 group-open:bg-blue-50 group-open:text-electric [&::-webkit-details-marker]:hidden">
                <x-ui.icon name="menu" class="size-5 group-open:hidden" />
                <x-ui.icon name="close" class="hidden size-5 group-open:block" />
                Menü
            </summary>
            <nav aria-label="Mobil menü" class="absolute inset-x-0 top-full max-h-[70vh] overflow-y-auto border-b border-slate-200 bg-white py-4 shadow-lg">
                <ul class="site-container grid divide-y divide-slate-100 text-sm font-semibold">
                    @foreach($links as $link)
                        <li>
                            <a href="{{ $link['url'] }}" @if($link['current']) aria-current="page" @endif class="flex min-h-12 items-center justify-between gap-3 border-l-2 border-transparent px-3 py-2 wrap-anywhere hover:bg-mist hover:text-electric aria-[current=page]:border-electric aria-[current=page]:bg-blue-50 aria-[current=page]:text-electric">
                                {{ $link['label'] }}
                                <x-ui.icon name="chevron" class="size-4 shrink-0 text-slate-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </details>
    </div>
</header>
