<section id="kurumsal" aria-labelledby="about-title" class="min-w-0">
    <h2 id="about-title" class="section-title">Ahmetoğlu hakkında</h2>
    <p class="mt-5 text-base leading-8 whitespace-pre-line text-slate-700 wrap-anywhere">{{ $general->company_description ?: 'Kablo, şalt, aydınlatma ve elektrik tesisat malzemelerini bir araya getiriyoruz. Ürünler hakkında teknik bilgi için bizimle iletişime geçebilirsiniz.' }}</p>
    <a href="{{ route('page.show', 'hakkimizda') }}" aria-label="Devamı: Ahmetoğlu hakkında" class="mt-6 inline-flex min-h-11 items-center gap-3 rounded-md bg-electric px-4 text-sm font-semibold text-white hover:bg-ink">
        Devamı <x-ui.icon class="size-4" />
    </a>
</section>
