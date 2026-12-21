@props(['general', 'branding', 'navigationPages' => []])
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="site-container flex min-h-22 items-center justify-between gap-4 py-2.5">
            <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('site_logo')" :image="method_exists($branding, 'imageSources') ? $branding->imageSources('site_logo') : null" class="min-w-0 max-w-[calc(100%-6.5rem)] lg:max-w-72" />
            <nav aria-label="Ana menü" class="hidden min-w-0 flex-1 lg:block">
                <ul class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-sm font-medium">
                    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">Ana Sayfa</a></li>
                    <li><a href="{{ route('product.index') }}" @if(request()->routeIs('product.*', 'category.show')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">Ürünler</a></li>
                    @foreach($navigationPages as $navigationPage)
                        <li><a href="{{ route('page.show', $navigationPage->slug) }}" @if(request()->routeIs('page.show') && request()->route('slug') === $navigationPage->slug) aria-current="page" @endif class="inline-flex min-h-11 max-w-48 items-center py-2 wrap-anywhere hover:text-electric aria-[current=page]:text-electric">{{ $navigationPage->title }}</a></li>
                    @endforeach
                    <li><a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">Kataloglar</a></li>
                    <li><a href="{{ route('reference.index') }}" @if(request()->routeIs('reference.*')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">Referanslar</a></li>
                    <li><a href="{{ route('contact.show') }}" @if(request()->routeIs('contact.show')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">İletişim</a></li>
                </ul>
            </nav>
            <details class="group lg:hidden" data-mobile-menu data-site-menu>
                <summary class="flex min-h-11 min-w-11 list-none items-center justify-center gap-2 rounded-md border border-slate-200 px-3 text-sm font-medium [&::-webkit-details-marker]:hidden"><x-ui.icon name="menu" />Menü</summary>
                <nav aria-label="Mobil menü" class="absolute inset-x-0 top-full max-h-[70vh] overflow-y-auto border-b border-slate-200 bg-white p-5 shadow-lg">
                    <ul class="site-container flex flex-col divide-y divide-slate-100 text-base font-medium">
                        <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif class="flex min-h-12 items-center py-3 aria-[current=page]:text-electric">Ana Sayfa</a></li>
                        <li><a href="{{ route('product.index') }}" @if(request()->routeIs('product.*', 'category.show')) aria-current="page" @endif class="flex min-h-12 items-center py-3 aria-[current=page]:text-electric">Ürünler</a></li>
                        @foreach($navigationPages as $navigationPage)<li><a href="{{ route('page.show', $navigationPage->slug) }}" @if(request()->routeIs('page.show') && request()->route('slug') === $navigationPage->slug) aria-current="page" @endif class="flex min-h-12 items-center py-3 wrap-anywhere aria-[current=page]:text-electric">{{ $navigationPage->title }}</a></li>@endforeach
                        <li><a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">Kataloglar</a></li>
                        <li><a href="{{ route('reference.index') }}" @if(request()->routeIs('reference.*')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">Referanslar</a></li>
                        <li><a href="{{ route('contact.show') }}" @if(request()->routeIs('contact.show')) aria-current="page" @endif class="flex min-h-11 items-center py-2 hover:text-electric aria-[current=page]:font-semibold aria-[current=page]:text-electric">İletişim</a></li>
                    </ul>
                </nav>
            </details>
        </div>
    </header>
