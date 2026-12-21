@php
    $cover = $product->getFirstMedia('gallery');
    $coverImage = $cover ? app(\App\Services\ResponsiveImageService::class)->forMedia($cover, 'product-gallery') : null;
    $gallerySizes = '(min-width: 1280px) 590px, (min-width: 1024px) 48vw, 100vw';
@endphp
<x-layouts.app
    :preload-image="($coverImage['src'] ?? null) ?: $branding->imageUrl('default_product_image')"
    :preload-srcset="$coverImage['srcset'] ?? null" :preload-sizes="$gallerySizes"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>
    <main id="ana-icerik" class="site-container pt-6 pb-16 wrap-anywhere sm:pt-10">
        <x-site.page-heading :title="$product->name" :links="$breadcrumbs" :show-title="false" />
        @include('product.partials.details')
        @include('product.partials.related')
    </main>
</x-layouts.app>
