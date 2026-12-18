<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description"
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
                        <nav class="flex flex-wrap gap-x-5 text-sm font-semibold text-electric" aria-label="Sosyal medya">
                            @foreach($socialLinks as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-1 hover:underline">{{ $link['label'] }}<span class="sr-only"> (yeni sekmede açılır)</span><x-ui.icon class="size-4 -rotate-45" /></a>
                            @endforeach
                        </nav>
                    @endif
                </x-slot:actions>
            </x-site.page-heading>
        </div>
        <div class="site-container grid items-start gap-8 pb-14 lg:grid-cols-[1.25fr_1fr] lg:gap-12">
            @include('contact.partials.form')
            @include('contact.partials.information')
        </div>
        @include('contact.partials.map')
    </main>
</x-layouts.app>
