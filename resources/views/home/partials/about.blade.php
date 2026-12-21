<section id="kurumsal" aria-labelledby="about-title" class="min-w-0 rounded-2xl bg-mist p-6 sm:p-9">
    <h2 id="about-title" class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">Ahmetoğlu'nu tanıyın</h2>
    <p class="mt-4 max-w-prose text-base leading-7 text-slate-700 wrap-anywhere">{{ $general->company_description ?: 'Kablo, şalt, aydınlatma ve elektrik tesisat malzemelerini bir araya getiriyoruz. Ürün gruplarını inceleyebilir, teknik bilgi için bizimle iletişime geçebilirsiniz.' }}</p>
    <a href="{{ route('contact.show') }}" class="mt-5 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">İletişime geçin <x-ui.icon class="size-4" /></a>
</section>
