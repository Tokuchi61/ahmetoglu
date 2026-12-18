<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik" class="site-container pt-6 pb-16 wrap-anywhere sm:pt-10">
        <x-site.page-heading :title="$product->name" :links="$breadcrumbs" />
        @include('product.partials.details')
        @include('product.partials.related')
    </main>
</x-layouts.app>
