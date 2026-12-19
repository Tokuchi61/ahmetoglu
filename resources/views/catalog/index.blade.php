<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading title="Kataloglar" />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($catalogs as $catalog)
                <article class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="mb-4 inline-flex min-h-9 w-fit items-center gap-2 rounded-lg bg-blue-50 px-3 text-xs font-semibold text-electric"><x-ui.icon name="layers" class="size-4" />PDF</span>
                    <h2 class="text-lg font-semibold wrap-anywhere">{{ $catalog->name }}</h2>
                    @if($catalog->description)<p class="mt-2 text-sm leading-6 wrap-anywhere text-slate-600">{{ $catalog->description }}</p>@endif
                    <div class="mt-auto flex flex-wrap gap-2 pt-5">
                        <x-ui.button :href="route('catalog.show', $catalog)">Görüntüle</x-ui.button>
                        <a class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 px-4 text-sm font-semibold hover:text-electric" href="{{ route('catalog.file', [$catalog, 'download']) }}">{{ $catalog->source === 'url' ? 'PDF kaynağı' : 'İndir' }}</a>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Yayımlanmış katalog bulunmuyor.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $catalogs->links('components.ui.pagination') }}</div>
    </main>
</x-layouts.app>
