<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading eyebrow="Kurumsal" :title="$page->title" />
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_17rem]">
            <article class="page-content min-w-0 max-w-4xl rounded-2xl border border-slate-200 p-5 sm:p-8" aria-label="{{ $page->title }} içeriği">{!! $content !!}</article>
            <aside class="self-start rounded-lg border border-slate-200 bg-mist p-6">
                <h2 class="text-lg font-semibold">Kurumsal sayfalar</h2>
                <nav aria-label="Kurumsal sayfalar" class="mt-4 grid gap-1">
                    @foreach($navigationPages as $navigationPage)<a href="{{ route('pages.show', $navigationPage->slug) }}" @if($navigationPage->slug === $page->slug) aria-current="page" @endif class="min-h-11 rounded-md px-3 py-3 text-sm wrap-anywhere hover:bg-white hover:text-electric aria-[current=page]:bg-white aria-[current=page]:font-semibold aria-[current=page]:text-electric">{{ $navigationPage->title }}</a>@endforeach
                </nav>
                <div class="mt-6 border-t border-slate-200 pt-6"><h2 class="text-base font-semibold">Birlikte çözüm bulalım.</h2><p class="mt-3 text-sm leading-6 text-slate-600">Sorularınız ve proje ihtiyaçlarınız için bizimle iletişime geçin.</p><x-site.button :href="route('contact.show')" class="mt-5 w-full">İletişime geçin</x-site.button></div>
            </aside>
        </div>
    </main>
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" />
</x-site.layout>
