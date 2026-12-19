<x-layouts.app
    :preload-image="$products->isEmpty() ? null : ($products->first()->coverUrl('thumb') ?: $branding->imageUrl('default_product_image'))"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik" class="site-container pt-6 pb-16 wrap-anywhere sm:pt-10">
        @include('product.partials.listing')
    </main>
</x-layouts.app>
