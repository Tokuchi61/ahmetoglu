<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik">
        <div class="site-container pt-6 sm:pt-10">
            <x-site.page-heading :title="isset($quoteProduct) ? 'Teklif alın' : 'İletişim'"
                :links="isset($quoteProduct) ? [['label' => 'İletişim', 'url' => route('contact.show')]] : []"
                :description="isset($quoteProduct) ? 'Ürün için ihtiyaç duyduğunuz miktarı ve proje bilgilerini paylaşabilirsiniz.' : 'Ürünlerimiz ve projeleriniz için bize ulaşın.'">
                <x-slot:actions>
                    @if($socialLinks)
                        <nav class="flex flex-wrap gap-2" aria-label="Sosyal medya">
                            @foreach($socialLinks as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $link['label'] }} (yeni sekmede açılır)" title="{{ $link['label'] }}" class="grid size-11 place-items-center rounded-xl border border-slate-200 bg-white text-ink shadow-sm hover:border-electric hover:bg-blue-50 hover:text-electric focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-electric"><x-ui.icon :name="$link['platform']" class="size-5" /></a>
                            @endforeach
                        </nav>
                    @endif
                </x-slot:actions>
            </x-site.page-heading>
        </div>
        @if($phone || $contact->address || $whatsappUrl)
            <nav aria-label="Hızlı iletişim" class="site-container mb-6 flex flex-wrap gap-2">
                @if($phone)<a href="{{ $phone }}" class="quick-contact"><x-ui.icon name="phone" class="size-4" /> Hemen ara</a>@endif
                @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="quick-contact"><x-ui.icon name="chat" class="size-4" /> WhatsApp<span class="sr-only"> (yeni sekmede açılır)</span></a>@endif
                @if($contact->address)<a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($contact->address) }}" target="_blank" rel="noopener noreferrer" class="quick-contact"><x-ui.icon name="pin" class="size-4" /> Yol tarifi<span class="sr-only"> (yeni sekmede açılır)</span></a>@endif
            </nav>
        @endif
        <div class="site-container grid items-start gap-8 pb-14 lg:grid-cols-[1.25fr_1fr] lg:gap-12">
            @include('contact.partials.form')
            @include('contact.partials.information')
        </div>
        @include('contact.partials.map')
    </main>
</x-layouts.app>
