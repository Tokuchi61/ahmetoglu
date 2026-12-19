<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik" class="site-container pt-6 pb-16 sm:pt-10">
        <x-site.page-heading eyebrow="Kurumsal" :title="$page->title" />
        <article class="page-content w-full min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:p-10" aria-label="{{ $page->title }} içeriği"><div class="page-body w-full min-w-0">{!! $content !!}</div></article>
    </main>
</x-layouts.app>
