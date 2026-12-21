@php($firstImage = $products->first()?->coverImage() ?? (method_exists($branding, 'imageSources') ? $branding->imageSources('default_product_image') : null))
<x-layouts.app
    :preload-image="$products->isEmpty() ? null : ($firstImage['src'] ?? null)" :preload-srcset="$firstImage['srcset'] ?? null" preload-sizes="(min-width: 1280px) 240px, (min-width: 640px) 220px, 100vw"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik" class="site-container pt-6 pb-16 wrap-anywhere sm:pt-10">
        @include('product.partials.listing')
    </main>
</x-layouts.app>
