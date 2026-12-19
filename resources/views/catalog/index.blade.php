<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading title="Kataloglar" />
        <section aria-label="PDF katalog listesi" class="rounded-2xl border border-slate-200 bg-slate-50 p-3 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($catalogs as $catalog)
                    <article class="flex min-w-0 flex-col group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                        <div class="relative grid h-44 place-items-center border-b border-slate-200 bg-mist p-3 sm:h-52">
                            @if($catalog->cover_path)
                                <img src="{{ Storage::disk('public')->url($catalog->cover_path) }}" alt="" width="320" height="208" loading="lazy" class="h-full max-h-full w-full object-contain">
                            @else
                                <x-ui.icon name="layers" class="size-12 text-slate-400" />
                            @endif
                            <span class="absolute top-3 right-3 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-ink">PDF</span>
                        </div>
                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                        <h2 class="text-lg font-semibold wrap-anywhere">{{ $catalog->name }}</h2>
                        @if($catalog->description)<p class="mt-2 line-clamp-3 text-sm leading-6 wrap-anywhere text-slate-600">{{ $catalog->description }}</p>@endif
                        <div class="mt-auto flex flex-wrap gap-2 pt-5">
                            <x-ui.button :href="route('catalog.show', $catalog)">Görüntüle</x-ui.button>
                            <a class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 px-4 text-sm font-semibold hover:text-electric" href="{{ route('catalog.file', [$catalog, 'download']) }}">{{ $catalog->source === 'url' ? 'PDF kaynağı' : 'İndir' }}</a>
                        </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Yayımlanmış katalog bulunmuyor.</p>
                @endforelse
            </div>
            @if($catalogs->hasPages())
                <div class="mt-5 border-t border-slate-200 pt-4">{{ $catalogs->links('components.ui.pagination') }}</div>
            @endif
        </section>
    </main>
</x-layouts.app>
