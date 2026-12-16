<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <div class="bg-ink text-white">
        <div class="site-container flex min-h-10 flex-wrap items-center justify-between gap-x-5 gap-y-1 py-2 text-xs">
            <p class="flex items-center gap-2"><x-site.icon name="bolt" class="size-3.5 text-signal" /> Elektrik malzemelerinde doğru bağlantı.</p>
            <div class="flex items-center gap-5">
                @if($email)<a href="mailto:{{ $email }}" class="hidden items-center gap-2 text-slate-200 hover:text-white sm:inline-flex"><x-site.icon name="mail" class="size-3.5" />{{ $email }}</a>@endif
                @if($phone)<a href="{{ $phone }}" class="inline-flex items-center gap-2 font-medium"><x-site.icon name="phone" class="size-3.5 text-signal" />{{ $contact->phone }}</a>@else<a href="#iletisim" class="font-medium hover:underline">Birlikte çözüm bulalım</a>@endif
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="site-container flex h-22 items-center justify-between gap-5">
            <x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('site_logo')" class="min-w-0 max-w-[calc(100%-6.5rem)] lg:max-w-64" />
            <nav aria-label="Ana menü" class="hidden lg:block">
                <ul class="flex items-center gap-7 text-sm font-medium">
                    <li><a href="#ana-icerik" aria-current="page" class="py-4 text-electric">Ana Sayfa</a></li>
                    <li><a href="#kurumsal" class="py-4 hover:text-electric">Kurumsal</a></li>
                    <li><a href="#kategoriler" class="py-4 hover:text-electric">Ürün Grupları</a></li>
                    <li><a href="#referanslar" class="py-4 hover:text-electric">Referanslar</a></li>
                    <li><a href="#iletisim" class="py-4 hover:text-electric">İletişim</a></li>
                </ul>
            </nav>
            <div class="hidden lg:block"><x-site.button href="#iletisim">Teklif için iletişime geçin</x-site.button></div>
            <details class="group lg:hidden" data-mobile-menu>
                <summary class="flex min-h-11 min-w-11 list-none items-center justify-center gap-2 rounded-md border border-slate-200 px-3 text-sm font-medium [&::-webkit-details-marker]:hidden"><x-site.icon name="menu" />Menü</summary>
                <nav aria-label="Mobil menü" class="absolute inset-x-0 top-full border-b border-slate-200 bg-white p-5 shadow-lg">
                    <ul class="site-container flex flex-col divide-y divide-slate-100 text-base font-medium">
                        @foreach(['ana-icerik' => 'Ana Sayfa', 'kurumsal' => 'Kurumsal', 'kategoriler' => 'Ürün Grupları', 'referanslar' => 'Referanslar', 'iletisim' => 'İletişim'] as $anchor => $label)
                            <li><a href="#{{ $anchor }}" class="flex min-h-12 items-center justify-between py-3">{{ $label }}<x-site.icon class="size-4 text-electric" /></a></li>
                        @endforeach
                    </ul>
                </nav>
            </details>
        </div>
    </header>

    <main id="ana-icerik">
        <section aria-labelledby="hero-title" class="relative isolate overflow-hidden bg-ink text-white">
            <img src="{{ asset('images/home/electrical-panel.webp') }}" alt="Düzenli kablo bağlantıları ve devre kesicilerden oluşan elektrik dağıtım panosu" width="1672" height="941" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full object-cover object-[65%_center]" />
            <div class="absolute inset-0 -z-10 bg-ink/85 lg:bg-transparent lg:bg-linear-to-r lg:from-ink lg:via-ink/90 lg:to-ink/15" aria-hidden="true"></div>
            <div class="site-container relative flex min-h-150 items-center py-20 sm:min-h-165 lg:py-28">
                <div class="hero-intro max-w-2xl">
                    <p class="mb-7 inline-flex items-center gap-3 text-sm font-medium text-slate-100"><span class="h-px w-8 bg-signal" aria-hidden="true"></span>{{ $general->site_name }} Elektrik Malzemeleri</p>
                    <h1 id="hero-title" class="max-w-xl text-[clamp(2.8rem,5.3vw,4.65rem)] leading-[1.07] font-semibold tracking-[-0.045em] text-balance">{{ $general->site_slogan ?: 'Hayata enerji veren doğru bağlantılar.' }}</h1>
                    <p class="mt-7 max-w-lg text-base leading-8 text-slate-200 sm:text-lg">Kablodan aydınlatmaya, şalt ürünlerinden tesisat çözümlerine. Projenizin her bağlantısında Ahmetoğlu yanınızda.</p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <x-site.button href="#kategoriler">Ürün gruplarını keşfedin</x-site.button>
                        <x-site.button href="#iletisim" variant="outline">Projenizi konuşalım</x-site.button>
                    </div>
                    <div class="mt-12 flex max-w-lg flex-wrap gap-x-7 gap-y-3 border-t border-white/20 pt-6 text-xs text-slate-100 sm:text-sm">
                        <span class="flex items-center gap-2"><x-site.icon name="check" class="size-4 text-signal" />İhtiyaca uygun ürün</span>
                        <span class="flex items-center gap-2"><x-site.icon name="check" class="size-4 text-signal" />Birlikte doğru seçim</span>
                        <span class="flex items-center gap-2"><x-site.icon name="check" class="size-4 text-signal" />Kolay iletişim</span>
                    </div>
                </div>
                <div class="absolute right-12 bottom-8 hidden items-center gap-3 border-l-2 border-signal pl-4 text-xs leading-5 text-white lg:flex"><span>Doğru malzeme.<br />Sağlam bir başlangıç.</span><x-site.icon name="bolt" class="size-7 text-signal" /></div>
            </div>
        </section>

        <section id="kategoriler" aria-labelledby="categories-title" class="section-space bg-mist">
            <div class="site-container">
                <div class="mb-10 flex flex-col justify-between gap-5 md:flex-row md:items-end">
                    <div><p class="mb-3 text-sm font-semibold text-electric">Ürün grupları</p><h2 id="categories-title" class="section-title">İhtiyacınız olan enerji,<br class="hidden sm:block" /> doğru ürünle başlar.</h2></div>
                    <p class="max-w-sm text-sm leading-7 text-slate-600">Küçük bir yenilemeden kapsamlı bir projeye, elektrik malzemelerini kullanım alanına göre keşfedin.</p>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6 lg:gap-4">
                    @foreach($categories as $category)
                        <a href="#urunler" class="group flex flex-col items-center rounded-lg border border-slate-200 bg-white px-3 pt-4 pb-5 text-center transition-colors hover:border-electric hover:bg-blue-50/40">
                            <x-site.product-art :type="$category['type']" :uid="'category-'.$loop->index" class="aspect-[5/4] w-full max-w-44" />
                            <h3 class="mt-3 text-sm leading-5 font-semibold">{{ $category['name'] }}</h3>
                            <span class="mt-3 flex items-center gap-2 text-xs text-slate-500 group-hover:text-electric">Keşfedin<x-site.icon class="size-3.5" /></span>
                        </a>
                    @endforeach
                </div>
                <p class="mt-5 text-xs leading-5 text-slate-500">Ürün grupları ve görseller örnek sunumdur. Güncel ürün ve tedarik bilgisi için bizimle iletişime geçin.</p>
            </div>
        </section>

        <section id="kurumsal" aria-labelledby="about-title" class="section-space">
            <div class="site-container grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
                <div class="relative pb-6 pr-6">
                    <div class="absolute inset-x-6 inset-y-6 rounded-lg bg-mist" aria-hidden="true"></div>
                    <img src="{{ asset('images/home/electrical-panel.webp') }}" alt="Şalt ve dağıtım ekipmanlarının detay görünümü, temsili görsel" width="800" height="720" loading="lazy" class="relative aspect-[10/9] w-full rounded-lg object-cover object-right" />
                    <div class="absolute right-0 bottom-0 flex max-w-65 items-center gap-4 rounded-md bg-electric p-5 text-white shadow-lg"><x-site.icon name="bolt" class="size-9 shrink-0" /><p class="text-sm font-medium leading-6">Her bağlantıda<br />birlikte daha ileriye.</p></div>
                </div>
                <div>
                    <p class="mb-4 text-sm font-semibold text-electric">Ahmetoğlu'nu tanıyın</p>
                    <h2 id="about-title" class="section-title">Sadece malzeme değil,<br class="hidden sm:block" /> çözüm odaklı bir yaklaşım.</h2>
                    <p class="mt-6 text-base leading-8 text-slate-600">{{ $general->company_description ?: 'Elektrik, bir yapının görünmeyen ama hayatı mümkün kılan gücüdür. Ahmetoğlu olarak kablo, şalt, aydınlatma ve tesisat malzemelerini tek bir çatı altında buluşturmayı hedefliyoruz.' }}</p>
                    <p class="mt-4 text-sm leading-7 text-slate-600">İster yaşam alanınız ister iş yeriniz için olsun; ihtiyacınızı dinleyerek, kullanım amacınıza uygun ürünleri birlikte değerlendirelim.</p>
                    <div class="mt-7 grid grid-cols-1 gap-4 border-y border-slate-200 py-6 sm:grid-cols-2">
                        <span class="flex items-center gap-3 text-sm font-medium"><x-site.icon name="check" class="size-5 text-electric" />İhtiyaca odaklanan yaklaşım</span>
                        <span class="flex items-center gap-3 text-sm font-medium"><x-site.icon name="check" class="size-5 text-electric" />Açık ve kolay iletişim</span>
                    </div>
                    <a href="#iletisim" class="mt-6 inline-flex min-h-11 items-center gap-3 text-sm font-semibold text-electric">Birlikte çalışalım<x-site.icon class="size-4" /></a>
                </div>
            </div>
        </section>

        <section id="urunler" aria-labelledby="products-title" class="section-space border-t border-slate-100">
            <div class="site-container">
                <div class="mb-10 flex flex-wrap items-end justify-between gap-5">
                    <div><p class="mb-3 text-sm font-semibold text-electric">Ürün seçkisi</p><h2 id="products-title" class="section-title">Projenizin temel parçaları.</h2></div>
                    <a href="#iletisim" class="inline-flex min-h-11 items-center gap-3 text-sm font-semibold text-electric">Ürün danışın<x-site.icon class="size-4" /></a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($products as $product)<x-site.product-card :product="$product" :index="$loop->index" :image="$branding->imageUrl('default_product_image')" />@endforeach
                </div>
                <p class="mt-5 text-xs leading-5 text-slate-500">Örnek ürün seçkisidir; satış kataloğu değildir. Model, teknik özellik ve bulunabilirlik bilgisi için bize ulaşın.</p>
            </div>
        </section>

        <section aria-labelledby="why-title" class="relative overflow-hidden bg-ink text-white">
            <div class="circuit-pattern absolute inset-0" aria-hidden="true"></div>
            <div class="site-container relative grid gap-12 py-16 lg:grid-cols-[.85fr_1.4fr] lg:gap-20 lg:py-20">
                <div><p class="mb-4 text-sm font-medium text-signal">Neden Ahmetoğlu?</p><h2 id="why-title" class="section-title">Doğru seçim,<br />güçlü bir başlangıç.</h2><p class="mt-6 max-w-sm text-sm leading-7 text-slate-300">Her projenin ihtiyacı farklıdır. Bizim için önemli olan, size uygun çözümü birlikte bulmaktır.</p></div>
                <div class="grid gap-x-9 gap-y-8 sm:grid-cols-2">
                    @foreach([
                        ['icon' => 'box', 'title' => 'Bir arada ürün grupları', 'text' => 'Kablo, şalt, aydınlatma ve tesisat ihtiyaçlarını birlikte değerlendirin.'],
                        ['icon' => 'chat', 'title' => 'İhtiyacınızı dinliyoruz', 'text' => 'Kullanım alanınızı ve beklentilerinizi konuşarak başlayalım.'],
                        ['icon' => 'shield', 'title' => 'Bilinçli ürün seçimi', 'text' => 'Seçiminizi teknik gereksinimler ve uygulama koşullarıyla birlikte ele alın.'],
                        ['icon' => 'bolt', 'title' => 'Çözüme odaklanıyoruz', 'text' => 'Tek bir üründen proje ihtiyaçlarına kadar birlikte yol alalım.'],
                    ] as $reason)
                        <div class="border-t border-white/20 pt-5"><x-site.icon :name="$reason['icon']" class="mb-4 size-7 text-signal" /><h3 class="text-base font-semibold">{{ $reason['title'] }}</h3><p class="mt-2 text-sm leading-7 text-slate-300">{{ $reason['text'] }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="referanslar" aria-labelledby="references-title" class="section-space bg-mist">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_1.2fr] lg:items-center lg:gap-20">
                <div><p class="mb-3 text-sm font-semibold text-electric">Referanslar</p><h2 id="references-title" class="section-title">Farklı alanlar.<br />Ortak ihtiyaç: enerji.</h2><p class="mt-5 max-w-md text-sm leading-7 text-slate-600">Elektrik malzemelerinin hayat bulduğu uygulama alanlarına bir bakış. Projenizin ihtiyaçlarını birlikte konuşalım.</p></div>
                <div>
                    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200">
                        @foreach(['Konut projeleri' => 'Yaşam alanları', 'Ticari alanlar' => 'Mağaza ve ofisler', 'Endüstriyel yapılar' => 'Üretim alanları', 'Ortak kullanım alanları' => 'Sosyal alanlar'] as $area => $detail)
                            <div class="flex min-h-34 flex-col justify-center gap-2 bg-white p-5 sm:p-7"><h3 class="text-base font-semibold">{{ $area }}</h3><p class="text-xs text-slate-500">{{ $detail }}</p></div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs leading-5 text-slate-500">Örnek uygulama alanlarıdır. Tamamlanmış müşteri veya proje referansı olarak sunulmamaktadır.</p>
                </div>
            </div>
        </section>

        <section id="iletisim" aria-labelledby="contact-title" class="section-space">
            <div class="site-container">
                <div class="grid gap-12 lg:grid-cols-[1fr_1.1fr] lg:gap-20">
                    <div><p class="mb-4 text-sm font-semibold text-electric">İletişim</p><h2 id="contact-title" class="section-title">Bir sonraki projenize<br class="hidden sm:block" /> birlikte enerji verelim.</h2><p class="mt-6 max-w-md text-base leading-8 text-slate-600">İhtiyacınız olan ürünü biliyor ya da seçenekleri değerlendirmek istiyor olabilirsiniz. İlk adımı birlikte atalım.</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @if($phone)<x-site.button :href="$phone">Bizi arayın</x-site.button>@endif
                            @if($whatsappUrl)<x-site.button :href="$whatsappUrl" target="_blank" rel="noopener noreferrer">WhatsApp ile yazın<span class="sr-only"> (yeni sekmede açılır)</span></x-site.button>@endif
                            @if($email && !$phone && !$whatsappUrl)<x-site.button :href="'mailto:'.$email">E-posta gönderin</x-site.button>@endif
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-mist p-6 sm:p-9">
                        <h3 class="text-xl font-semibold">Bize ulaşın</h3>
                        <dl class="mt-6 grid gap-6 sm:grid-cols-2">
                            @if($phone)<div><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-site.icon name="phone" class="size-4" />Telefon</dt><dd><a href="{{ $phone }}" class="inline-flex min-h-8 items-center font-semibold hover:text-electric">{{ $contact->phone }}</a></dd></div>@endif
                            @if($alternativePhone)<div><dt class="mb-2 text-xs text-slate-500">Alternatif telefon</dt><dd><a href="{{ $alternativePhone }}" class="inline-flex min-h-8 items-center font-semibold hover:text-electric">{{ $contact->alternative_phone }}</a></dd></div>@endif
                            @if($email)<div class="min-w-0"><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-site.icon name="mail" class="size-4" />E-posta</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-8 items-center font-semibold break-all hover:text-electric">{{ $email }}</a></dd></div>@endif
                            @if($contact->fax)<div><dt class="mb-2 text-xs text-slate-500">Faks</dt><dd class="text-sm">{{ $contact->fax }}</dd></div>@endif
                            @if($contact->address)<div class="sm:col-span-2"><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-site.icon name="pin" class="size-4" />Adres</dt><dd class="text-sm leading-7 whitespace-pre-line">{{ $contact->address }}</dd></div>@endif
                        </dl>
                        @if(!$phone && !$alternativePhone && !$email && !$contact->address && !$whatsappUrl)<p class="mt-5 text-sm leading-7 text-slate-600">İletişim bilgilerimiz yakında burada yer alacak. Bizi ziyaret ettiğiniz için teşekkür ederiz.</p>@endif
                        <details class="mt-6 border-t border-slate-200 pt-4">
                            <summary class="flex min-h-11 items-center justify-between gap-3 text-sm font-semibold"><span class="flex items-center gap-2"><x-site.icon name="clock" class="size-4 text-electric" />Çalışma saatleri</span><span aria-hidden="true">+</span></summary>
                            <dl class="grid gap-3 pt-4 text-sm">
                                @foreach(\App\Settings\ContactSettings::weekdays() as $day => $label)
                                    @php($hours = $contact->working_hours[$day] ?? ['is_closed' => true, 'opening_time' => null, 'closing_time' => null])
                                    <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $hours['is_closed'] ? 'Kapalı' : (($hours['opening_time'] ?: '—').' – '.($hours['closing_time'] ?: '—')) }}</dd></div>
                                @endforeach
                            </dl>
                        </details>
                    </div>
                </div>
                @if($mapEmbed)<div class="mt-10 overflow-hidden rounded-lg border border-slate-200 [&_iframe]:h-80 [&_iframe]:w-full">{!! $mapEmbed !!}</div>@endif
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-700 bg-ink text-white">
        <div class="site-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
            <div><x-site.brand :name="$general->site_name" :logo="$branding->imageUrl('footer_logo') ?: $branding->imageUrl('site_logo')" :light="true" /><p class="mt-5 max-w-xs text-sm leading-7 text-slate-300">{{ $general->company_description ?: 'Doğru malzeme, sağlam bağlantılar. Elektrik ihtiyaçlarınız için birlikte çözüm bulalım.' }}</p></div>
            <div><h2 class="mb-4 text-sm font-semibold">Hızlı bağlantılar</h2><ul class="grid gap-1 text-sm text-slate-300">@foreach(['kurumsal' => 'Kurumsal', 'kategoriler' => 'Ürün Grupları', 'referanslar' => 'Referanslar', 'iletisim' => 'İletişim'] as $anchor => $label)<li><a href="#{{ $anchor }}" class="inline-flex min-h-10 items-center hover:text-white">{{ $label }}</a></li>@endforeach</ul></div>
            <div><h2 class="mb-4 text-sm font-semibold">Ürün grupları</h2><ul class="grid gap-1 text-sm text-slate-300">@foreach(array_slice($categories, 0, 4) as $category)<li><a href="#kategoriler" class="inline-flex min-h-10 items-center hover:text-white">{{ $category['name'] }}</a></li>@endforeach</ul></div>
            <div><h2 class="mb-4 text-sm font-semibold">Bağlantıda kalalım</h2>@if($phone)<a href="{{ $phone }}" class="inline-flex min-h-10 items-center text-base font-semibold">{{ $contact->phone }}</a>@endif @if($email)<a href="mailto:{{ $email }}" class="inline-flex min-h-10 items-center text-sm break-all text-slate-300">{{ $email }}</a>@endif<div class="mt-3 flex flex-wrap gap-x-4 gap-y-1">@foreach($socialLinks as $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center text-sm text-slate-300 hover:text-white">{{ $link['label'] }}<span class="sr-only"> (yeni sekmede açılır)</span></a>@endforeach</div>@if(!$phone && !$email && !$socialLinks)<p class="text-sm leading-7 text-slate-300">Enerjiniz hep yerinde olsun.</p>@endif</div>
        </div>
        <div class="border-t border-white/15"><div class="site-container flex flex-wrap items-center justify-between gap-3 py-6 text-xs leading-6 text-slate-300"><p>{{ $general->copyright_text ?: '© '.date('Y').' '.$general->site_name.'. Tüm hakları saklıdır.' }}</p>@if($general->company_legal_name)<p>{{ $general->company_legal_name }}</p>@endif<a href="#ana-icerik" class="inline-flex min-h-10 items-center gap-2 hover:text-white">Başa dön<x-site.icon class="size-4 -rotate-90" /></a></div></div>
    </footer>
</x-site.layout>
