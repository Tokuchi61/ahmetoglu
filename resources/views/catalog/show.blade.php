<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading :title="$catalog->name" :description="$catalog->description" :links="[['label'=>'Kataloglar','url'=>route('catalog.index')]]" />
        <section aria-label="Katalog görüntüleyici" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 p-3">
                @if($catalog->source === 'url')
                    <x-ui.button :href="route('catalog.file', [$catalog, 'view'])" target="_blank" rel="noopener noreferrer">PDF kaynağını aç</x-ui.button>
                    <p class="text-sm text-slate-600">Görüntüleme ve indirme, dosyanın yayımlandığı sitede yapılır.</p>
                @else
                    <a href="{{ route('catalog.file', [$catalog, 'full']) }}" target="_blank" rel="noopener noreferrer" data-catalog-fullscreen class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 px-3 text-sm font-semibold hover:text-electric"><x-ui.icon name="expand" class="size-4" /> Tam ekran</a>
                    <a href="{{ route('catalog.file', [$catalog, 'print']) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 text-sm font-semibold hover:text-electric" aria-label="Yazdırmak için PDF’yi yeni sekmede aç">Yazdır</a>
                    <x-ui.button :href="route('catalog.file', [$catalog, 'download'])">İndir</x-ui.button>
                @endif
            </div>
            @if($catalog->source !== 'url')
                <iframe data-catalog-frame class="block h-[72dvh] min-h-[25rem] w-full bg-mist" title="{{ $catalog->name }} PDF önizlemesi" src="{{ route('catalog.file', [$catalog, 'view']) }}"></iframe>
                <p class="p-3 text-sm text-slate-600">Yazdırma için açılan sekmedeki PDF araçlarını kullanın. <a class="font-semibold text-electric underline" href="{{ route('catalog.file', [$catalog,'view']) }}" target="_blank" rel="noopener noreferrer">PDF’yi yeni sekmede aç</a></p>
            @endif
        </section>
    </main>
</x-layouts.app>
