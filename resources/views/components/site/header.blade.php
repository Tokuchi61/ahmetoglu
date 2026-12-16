@props(['general', 'branding', 'contact', 'phone', 'email', 'socialLinks' => [], 'navigationPages' => []])
    <div class="bg-ink text-white">
        <div class="site-container flex min-h-10 flex-wrap items-center justify-between gap-x-5 gap-y-1 py-2 text-xs">
            <p class="flex items-center gap-2"><x-site.icon name="bolt" class="size-3.5 text-signal" /> Elektrik malzemelerinde doğru bağlantı.</p>
            <div class="flex items-center gap-5">
                @if($email)<a href="mailto:{{ $email }}" class="hidden items-center gap-2 text-slate-200 hover:text-white sm:inline-flex"><x-site.icon name="mail" class="size-3.5" />{{ $email }}</a>@endif
                @if($phone)<a href="{{ $phone }}" class="inline-flex items-center gap-2 font-medium"><x-site.icon name="phone" class="size-3.5 text-signal" />{{ $contact->phone }}</a>@else<a href="{{ route('contact.show') }}" class="font-medium hover:underline">Birlikte çözüm bulalım</a>@endif
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="site-container flex h-22 items-center justify-between gap-5">
            <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('site_logo')" class="min-w-0 max-w-[calc(100%-6.5rem)] lg:max-w-64" />
            <nav aria-label="Ana menü" class="hidden lg:block">
                <ul class="flex items-center gap-7 text-sm font-medium">
                    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">Ana Sayfa</a></li>
                    <li>
                        @if(count($navigationPages))
                            <details class="relative" data-site-menu>
                                <summary class="flex min-h-11 list-none items-center gap-2 py-2 hover:text-electric [&::-webkit-details-marker]:hidden">Kurumsal<span aria-hidden="true">⌄</span></summary>
                                <ul class="absolute top-full left-0 max-h-80 w-64 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                                    <li><a href="{{ route('home') }}#kurumsal" class="block rounded-md px-3 py-3 hover:bg-mist">Ahmetoğlu'nu tanıyın</a></li>
                                    @foreach($navigationPages as $navigationPage)<li><a href="{{ route('pages.show', $navigationPage->slug) }}" class="block rounded-md px-3 py-3 wrap-anywhere hover:bg-mist">{{ $navigationPage->title }}</a></li>@endforeach
                                </ul>
                            </details>
                        @else<a href="{{ route('home') }}#kurumsal" class="py-4 hover:text-electric">Kurumsal</a>@endif
                    </li>
                    <li><a href="{{ route('home') }}#kategoriler" class="py-4 hover:text-electric">Ürün Grupları</a></li>
                    <li><a href="{{ route('home') }}#referanslar" class="py-4 hover:text-electric">Referanslar</a></li>
                    <li><a href="{{ route('contact.show') }}" @if(request()->routeIs('contact.*')) aria-current="page" @endif class="py-4 hover:text-electric aria-[current=page]:text-electric">İletişim</a></li>
                </ul>
            </nav>
            <div class="hidden lg:block"><x-site.button href="{{ route('contact.show') }}">Teklif için iletişime geçin</x-site.button></div>
            <details class="group lg:hidden" data-mobile-menu data-site-menu>
                <summary class="flex min-h-11 min-w-11 list-none items-center justify-center gap-2 rounded-md border border-slate-200 px-3 text-sm font-medium [&::-webkit-details-marker]:hidden"><x-site.icon name="menu" />Menü</summary>
                <nav aria-label="Mobil menü" class="absolute inset-x-0 top-full max-h-[70vh] overflow-y-auto border-b border-slate-200 bg-white p-5 shadow-lg">
                    <ul class="site-container flex flex-col divide-y divide-slate-100 text-base font-medium">
                        @foreach(['ana-icerik' => 'Ana Sayfa', 'kurumsal' => 'Kurumsal', 'kategoriler' => 'Ürün Grupları', 'referanslar' => 'Referanslar', 'iletisim' => 'İletişim'] as $anchor => $label)
                            <li><a href="{{ $anchor === 'iletisim' ? route('contact.show') : route('home').'#'.$anchor }}" class="flex min-h-12 items-center justify-between py-3">{{ $label }}<x-site.icon class="size-4 text-electric" /></a></li>
                        @endforeach
                        @foreach($navigationPages as $navigationPage)<li><a href="{{ route('pages.show', $navigationPage->slug) }}" class="flex min-h-12 items-center py-3 wrap-anywhere">{{ $navigationPage->title }}</a></li>@endforeach
                    </ul>
                </nav>
            </details>
        </div>
    </header>
