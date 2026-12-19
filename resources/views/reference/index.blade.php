<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading title="Referanslar" />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($references as $reference)
                <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="grid h-28 place-items-center border-b border-slate-200 bg-mist p-4">
                        @if($reference->logo)
                            <img class="h-full max-h-full w-full max-w-48 object-contain" width="192" height="72" loading="lazy" src="{{ Storage::disk('public')->url($reference->logo) }}" alt="">
                        @else
                            <span class="grid size-12 place-items-center rounded-xl border border-slate-200 bg-white text-lg font-semibold text-ink" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($reference->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                    <h2 class="text-lg font-semibold wrap-anywhere">{{ $reference->name }}</h2>
                    @if($reference->description)<p class="mt-2 text-sm leading-6 whitespace-pre-line wrap-anywhere text-slate-600">{{ $reference->description }}</p>@endif
                    @if(filter_var($reference->website, FILTER_VALIDATE_URL) && in_array(parse_url($reference->website, PHP_URL_SCHEME), ['http', 'https'], true))
                        <a class="mt-auto inline-flex min-h-11 pt-3 items-center gap-2 text-sm font-semibold text-electric hover:underline" href="{{ $reference->website }}" target="_blank" rel="noopener noreferrer">Firma internet sitesi <x-ui.icon class="size-4" /><span class="sr-only"> (yeni sekmede açılır)</span></a>
                    @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Yayımlanmış referans bulunmuyor.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $references->links('components.ui.pagination') }}</div>
    </main>
</x-layouts.app>
