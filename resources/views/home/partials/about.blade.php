<section id="kurumsal" aria-labelledby="about-title" class="relative isolate min-w-0 overflow-hidden bg-ink px-6 py-8 text-white sm:px-9 sm:py-10">
    <div class="circuit-pattern pointer-events-none absolute inset-0 -z-10 opacity-50" aria-hidden="true"></div>
    <div class="mb-5 h-1 w-10 rounded-full bg-signal" aria-hidden="true"></div>
    <h2 id="about-title" class="text-2xl font-semibold tracking-tight text-balance sm:text-3xl">Ahmetoğlu hakkında</h2>
    <p class="mt-4 max-w-prose text-sm leading-7 whitespace-pre-line text-slate-200 wrap-anywhere sm:text-base">{{ $general->company_description ?: 'Kablo, şalt, aydınlatma ve elektrik tesisat malzemelerini bir araya getiriyoruz. Ürünler hakkında teknik bilgi için bizimle iletişime geçebilirsiniz.' }}</p>
    <a href="{{ route('page.show', 'hakkimizda') }}" aria-label="Devamı: Ahmetoğlu hakkında" class="mt-5 inline-flex min-h-11 items-center gap-3 rounded-md border border-white/30 px-4 text-sm font-semibold hover:bg-white/10">
        Devamı <x-ui.icon class="size-4 text-signal" />
    </a>
</section>
