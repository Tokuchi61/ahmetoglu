<x-layouts.app :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks">
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading title="Referanslar" />
        <section aria-label="Referans listesi" class="rounded-2xl border border-slate-200 bg-slate-50 p-3 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($references as $reference)
                    <x-reference.card :reference="$reference" />
                @empty
                    <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Yayımlanmış referans bulunmuyor.</p>
                @endforelse
            </div>
            @if($references->hasPages())
                <div class="mt-5 border-t border-slate-200 pt-4">{{ $references->links('components.ui.pagination') }}</div>
            @endif
        </section>
    </main>
</x-layouts.app>
