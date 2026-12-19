@props(['general', 'branding', 'contact', 'phone', 'email', 'socialLinks' => [], 'catalogGroups', 'navigationPages' => []])
    @php($footerLogo = $branding->imageUrl('footer_logo'))
    @php($siteLogo = $branding->imageUrl('site_logo'))
    <footer class="border-t border-slate-700 bg-ink text-white">
        <div class="site-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
            <div class="min-w-0">
                <x-site.brand :name="$general->site_name" :logo="$footerLogo ?: $siteLogo" :light="true"
                    :class="$siteLogo && ! $footerLogo ? 'max-w-full rounded-lg bg-white px-3 py-2 focus-visible:outline-white sm:px-4' : 'max-w-full'" />
                <p class="mt-5 max-w-xs text-sm leading-7 text-slate-300">{{ $general->company_description ?: 'Doğru malzeme, sağlam bağlantılar. Elektrik ihtiyaçlarınız için birlikte çözüm bulalım.' }}</p>
            </div>
            <div>
                <h2 class="mb-4 text-sm font-semibold">Hızlı bağlantılar</h2>
                <ul class="grid gap-1 text-sm text-slate-300">
                    <li><a href="{{ route('home') }}" class="inline-flex min-h-10 items-center hover:text-white">Ana Sayfa</a></li>
                    <li><a href="{{ route('product.index') }}" class="inline-flex min-h-10 items-center hover:text-white">Ürünler</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 items-center hover:text-white">Kataloglar</a></li>
                    <li><a href="{{ route('reference.index') }}" class="inline-flex min-h-10 items-center hover:text-white">Referanslar</a></li>
                    <li><a href="{{ route('contact.show') }}" class="inline-flex min-h-10 items-center hover:text-white">İletişim</a></li>
                    @foreach($navigationPages as $navigationPage)
                        <li><a href="{{ route('page.show', $navigationPage->slug) }}" class="inline-flex min-h-10 items-center wrap-anywhere hover:text-white">{{ $navigationPage->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            @if($catalogGroups->isNotEmpty())
            <div>
                <h2 class="mb-4 text-sm font-semibold">Ürün grupları</h2>
                <ul class="grid gap-1 text-sm text-slate-300">
                    @foreach($catalogGroups as $group)
                        <li><a href="{{ route('category.show', $group->slug) }}" class="inline-flex min-h-10 items-center wrap-anywhere hover:text-white">{{ $group->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            @endif
            <div><h2 class="mb-4 text-sm font-semibold">Bağlantıda kalalım</h2>@if($phone)<a href="{{ $phone }}" class="inline-flex min-h-10 items-center text-base font-semibold">{{ $contact->phone }}</a>@endif @if($email)<a href="mailto:{{ $email }}" class="inline-flex min-h-10 items-center text-sm break-all text-slate-300">{{ $email }}</a>@endif<div class="mt-3 flex flex-wrap gap-x-4 gap-y-1">@foreach($socialLinks as $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center text-sm text-slate-300 hover:text-white">{{ $link['label'] }}<span class="sr-only"> (yeni sekmede açılır)</span></a>@endforeach</div>@if(!$phone && !$email && !$socialLinks)<p class="text-sm leading-7 text-slate-300">Enerjiniz hep yerinde olsun.</p>@endif</div>
        </div>
        <div class="border-t border-white/15"><div class="site-container flex flex-wrap items-center justify-between gap-3 py-6 text-xs leading-6 text-slate-300"><p>{{ $general->copyright_text ?: '© '.date('Y').' '.$general->site_name.'. Tüm hakları saklıdır.' }}</p>@if($general->company_legal_name)<p>{{ $general->company_legal_name }}</p>@endif<a href="#ana-icerik" class="inline-flex min-h-10 items-center gap-2 hover:text-white">Başa dön<x-ui.icon class="size-4 -rotate-90" /></a></div></div>
    </footer>
