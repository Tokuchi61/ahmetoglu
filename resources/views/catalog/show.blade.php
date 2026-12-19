<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading :title="$catalog->name" :description="$catalog->description" :links="[['label'=>'Kataloglar','url'=>route('catalog.index')]]">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2" aria-label="Katalog işlemleri">
                    @if($catalog->source === 'url')
                        <x-ui.button :href="route('catalog.file', [$catalog, 'view'])" target="_blank" rel="noopener noreferrer">PDF kaynağını aç<span class="sr-only"> (yeni sekmede açılır)</span></x-ui.button>
                    @else
                        <a href="{{ route('catalog.file', [$catalog, 'full', $catalog->pdfFilename()]) }}#view=Fit" target="_blank" rel="noopener noreferrer" data-catalog-fullscreen class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold hover:text-electric"><x-ui.icon name="expand" class="size-4" /> Tam ekran</a>
                        <a href="{{ route('catalog.file', [$catalog, 'print', $catalog->pdfFilename()]) }}#view=Fit" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold hover:text-electric" aria-label="Yazdırmak için PDF’yi yeni sekmede aç">Yazdırmak için aç</a>
                        <x-ui.button :href="route('catalog.file', [$catalog, 'download'])">İndir</x-ui.button>
                    @endif
                </div>
            </x-slot:actions>
        </x-site.page-heading>
        @if($catalog->source !== 'url')
            <section aria-label="Katalog görüntüleyici" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div data-catalog-viewer class="bg-slate-900">
                    <div data-catalog-exit class="hidden items-center justify-between gap-3 px-4 py-2 text-white">
                        <span class="truncate font-semibold">{{ $catalog->name }}</span>
                        <button type="button" class="min-h-11 shrink-0 cursor-pointer rounded-lg border border-white/40 px-3 text-sm font-semibold">Tam ekrandan çık</button>
                    </div>
                    <iframe data-catalog-frame class="block h-[82dvh] min-h-[25rem] w-full bg-mist" title="{{ $catalog->name }}" src="{{ route('catalog.file', [$catalog, 'view', $catalog->pdfFilename()]) }}#page=1&amp;view=Fit"></iframe>
                </div>
                <p class="p-3 text-sm text-slate-600">Yazdırmak için açılan sekmedeki PDF araçlarını kullanın. <a class="font-semibold text-electric underline" href="{{ route('catalog.file', [$catalog, 'view', $catalog->pdfFilename()]) }}#view=Fit" target="_blank" rel="noopener noreferrer">PDF açılmadıysa yeni sekmede görüntüle</a></p>
            </section>
        @else
            <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600">Görüntüleme ve indirme, PDF’nin yayımlandığı sitede yapılır.</p>
        @endif
    </main>
</x-layouts.app>
