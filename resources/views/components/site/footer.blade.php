@props(['general', 'branding', 'contact', 'phone', 'email', 'socialLinks' => [], 'catalogGroups', 'navigationPages' => []])
@php
    $version = is_readable(base_path('VERSION')) ? trim((string) file_get_contents(base_path('VERSION'))) : null;
    $alternativePhone = \App\Settings\ContactSettings::phoneLink($contact->alternative_phone ?? null);
    $links = [
        ['name' => 'Ana Sayfa', 'url' => route('home')],
        ['name' => 'Ürünler', 'url' => route('product.index')],
        ['name' => 'Kataloglar', 'url' => route('catalog.index')],
        ['name' => 'Referanslar', 'url' => route('reference.index')],
        ['name' => 'İletişim', 'url' => route('contact.show')],
    ];

    foreach ($navigationPages as $navigationPage) {
        $links[] = ['name' => $navigationPage->title, 'url' => route('page.show', $navigationPage->slug)];
    }
@endphp

<footer class="bg-neutral-900 text-white [&_:focus-visible]:outline-signal">
    <div class="site-container grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-10 lg:py-14">
        <div class="min-w-0 border-b border-white/15 pb-6 sm:col-span-2 lg:col-span-1 lg:border-b-0 lg:pb-0">
            <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('footer_logo') ?: $branding->imageUrl('site_logo')" :image="method_exists($branding, 'imageSources') ? ($branding->imageSources('footer_logo') ?? $branding->imageSources('site_logo')) : null" :light="true" class="max-w-full" />
            @if(filled($general->site_slogan ?? null))
                <p class="mt-4 text-sm font-semibold text-white wrap-anywhere">{{ $general->site_slogan }}</p>
            @endif
            <p class="mt-2 max-w-md text-sm leading-6 text-slate-300 wrap-anywhere">{{ $general->company_description ?: 'Doğru malzeme, sağlam bağlantılar. Elektrik ihtiyaçlarınız için birlikte çözüm bulalım.' }}</p>
        </div>

        <nav aria-label="Alt menü" @class(['grid min-w-0 gap-5 sm:gap-8 lg:col-span-2', 'grid-cols-2' => $catalogGroups->isNotEmpty()])>
            <div class="min-w-0">
                <h2 class="mb-2 text-base font-semibold">Site bağlantıları</h2>
                <ul class="text-sm text-slate-300">
                    @foreach($links as $link)
                        <li>
                            <a href="{{ $link['url'] }}" class="inline-flex min-h-11 items-center py-1 wrap-anywhere underline-offset-4 hover:text-white hover:underline">{{ $link['name'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            @if($catalogGroups->isNotEmpty())
                <div class="min-w-0">
                    <h2 class="mb-2 text-base font-semibold">Ürün grupları</h2>
                    <ul class="text-sm text-slate-300">
                        @foreach($catalogGroups as $group)
                            <li>
                                <a href="{{ route('category.show', $group->slug) }}" class="inline-flex min-h-11 items-center py-1 wrap-anywhere underline-offset-4 hover:text-white hover:underline">{{ $group->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </nav>

        <div class="min-w-0 border-t border-white/15 pt-6 sm:border-t-0 sm:pt-0">
            <h2 class="mb-2 text-base font-semibold">İletişim</h2>
            <ul class="text-sm text-slate-300">
                @if($phone)
                    <li><a href="{{ $phone }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white"><x-ui.icon name="phone" class="size-4 shrink-0 text-signal" /><span class="wrap-anywhere">{{ $contact->phone }}</span></a></li>
                @endif
                @if($alternativePhone && $alternativePhone !== $phone)
                    <li>
                        <a href="{{ $alternativePhone }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white">
                            <x-ui.icon name="phone" class="size-4 shrink-0 text-signal" />
                            <span class="wrap-anywhere"><span class="block text-xs text-slate-400">Alternatif telefon</span>{{ $contact->alternative_phone }}</span>
                        </a>
                    </li>
                @endif
                @if($email)
                    <li><a href="mailto:{{ $email }}" class="inline-flex min-h-11 min-w-0 items-center gap-2 hover:text-white"><x-ui.icon name="mail" class="size-4 shrink-0 text-signal" /><span class="min-w-0 wrap-anywhere">{{ $email }}</span></a></li>
                @endif
                @if(!$phone && !$alternativePhone && !$email)
                    <li><a href="{{ route('contact.show') }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white hover:underline">İletişim sayfası <x-ui.icon class="size-4 shrink-0" /></a></li>
                @endif
            </ul>

            @if($socialLinks !== [])
                <h3 id="footer-social-title" class="mt-5 text-sm font-semibold text-slate-200">Sosyal medya</h3>
                <ul aria-labelledby="footer-social-title" class="mt-3 flex flex-wrap gap-2">
                    @foreach($socialLinks as $link)
                        <li>
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $link['label'] }} (yeni sekmede açılır)" class="grid size-11 place-items-center rounded-full border border-white/30 bg-white/5 text-white transition-colors hover:border-signal hover:bg-signal hover:text-ink">
                                <x-ui.icon :name="$link['platform']" class="size-5" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="border-t border-white/15 bg-black/15">
        <div class="site-container flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-4 text-xs leading-6 text-slate-300">
            <div class="min-w-0 wrap-anywhere">
                <p>{{ $general->copyright_text ?: '© '.date('Y').' '.$general->site_name.'. Tüm hakları saklıdır.' }}</p>
                @if(filled($general->company_legal_name) && $general->company_legal_name !== $general->site_name)
                    <p>{{ $general->company_legal_name }}</p>
                @endif
            </div>
            @if(filled($version))
                <span class="rounded-md border border-white/15 px-2.5 tabular-nums">Sürüm {{ $version }}</span>
            @endif
        </div>
    </div>
</footer>
