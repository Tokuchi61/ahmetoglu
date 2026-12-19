<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading title="Referanslar" />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($references as $reference)
                <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @if($reference->logo)
                        <div class="mb-4 grid h-24 place-items-center rounded-lg bg-mist p-3">
                            <img class="h-full w-full object-contain" width="192" height="72" loading="lazy" src="{{ Storage::disk('public')->url($reference->logo) }}" alt="">
                        </div>
                    @endif
                    <h2 class="text-lg font-semibold wrap-anywhere">{{ $reference->name }}</h2>
                    @if($reference->description)<p class="mt-2 text-sm leading-6 whitespace-pre-line wrap-anywhere text-slate-600">{{ $reference->description }}</p>@endif
                    @if(filter_var($reference->website, FILTER_VALIDATE_URL) && in_array(parse_url($reference->website, PHP_URL_SCHEME), ['http', 'https'], true))
                        <a class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline" href="{{ $reference->website }}" target="_blank" rel="noopener noreferrer">Firma internet sitesi <x-ui.icon class="size-4" /><span class="sr-only"> (yeni sekmede açılır)</span></a>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Yayımlanmış referans bulunmuyor.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $references->links('components.ui.pagination') }}</div>
    </main>
</x-layouts.app>
