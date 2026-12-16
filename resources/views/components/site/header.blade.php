@props(['general', 'branding', 'contact', 'phone', 'email', 'socialLinks' => [], 'navigationPages' => []])
    <div class="bg-ink text-white">
        <div class="site-container flex min-h-10 flex-wrap items-center justify-between gap-x-5 gap-y-1 py-2 text-xs">
            <p class="flex items-center gap-2"><x-site.icon name="bolt" class="size-3.5 text-signal" /> Elektrik malzemelerinde doğru bağlantı.</p>
            <div class="flex items-center gap-5">
                @if($email)<a href="mailto:{{ $email }}" class="hidden items-center gap-2 text-slate-200 hover:text-white sm:inline-flex"><x-site.icon name="mail" class="size-3.5" />{{ $email }}</a>@endif
                @if($phone)<a href="{{ $phone }}" class="inline-flex items-center gap-2 font-medium"><x-site.icon name="phone" class="size-3.5 text-signal" />{{ $contact->phone }}</a>@endif
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="site-container flex min-h-22 items-center justify-between gap-5 py-4">
            <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('site_logo')" class="min-w-0 max-w-[calc(100%-6.5rem)] lg:max-w-64" />
            <nav aria-label="Ana menü" class="hidden min-w-0 flex-1 lg:block">
                <ul class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-sm font-medium">
                    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">Ana Sayfa</a></li>
                    <li><a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">Ürünler</a></li>
                    @foreach($navigationPages as $navigationPage)
                        <li><a href="{{ route('pages.show', $navigationPage->slug) }}" @if(request()->routeIs('pages.show') && request()->route('slug') === $navigationPage->slug) aria-current="page" @endif class="inline-flex min-h-11 max-w-48 items-center py-2 wrap-anywhere hover:text-electric aria-[current=page]:text-electric">{{ $navigationPage->title }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div class="hidden lg:block"><x-site.button href="{{ route('contact.show') }}">İletişim</x-site.button></div>
            <details class="group lg:hidden" data-mobile-menu data-site-menu>
                <summary class="flex min-h-11 min-w-11 list-none items-center justify-center gap-2 rounded-md border border-slate-200 px-3 text-sm font-medium [&::-webkit-details-marker]:hidden"><x-site.icon name="menu" />Menü</summary>
                <nav aria-label="Mobil menü" class="absolute inset-x-0 top-full max-h-[70vh] overflow-y-auto border-b border-slate-200 bg-white p-5 shadow-lg">
                    <ul class="site-container flex flex-col divide-y divide-slate-100 text-base font-medium">
                        <li><a href="{{ route('home') }}" class="flex min-h-12 items-center py-3">Ana Sayfa</a></li>
                        <li><a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif class="flex min-h-12 items-center py-3 aria-[current=page]:text-electric">Ürünler</a></li>
                        @foreach($navigationPages as $navigationPage)<li><a href="{{ route('pages.show', $navigationPage->slug) }}" class="flex min-h-12 items-center py-3 wrap-anywhere">{{ $navigationPage->title }}</a></li>@endforeach
                    </ul>
                    <x-site.button :href="route('contact.show')" class="mt-4 w-full">İletişim</x-site.button>
                </nav>
            </details>
        </div>
    </header>
