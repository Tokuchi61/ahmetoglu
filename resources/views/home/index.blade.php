@php($heroImage = $slides->first()?->backgroundImage())
<x-layouts.app
    :preload-image="$heroImage['src'] ?? null" :preload-srcset="$heroImage['srcset'] ?? null" preload-sizes="100vw"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>

    <main id="ana-icerik">
        @include('home.partials.slider')

        @include('home.partials.announcements')

        @include('home.partials.categories')

        @include('home.partials.featured-products')

        @include('home.partials.about')

        @include('home.partials.advantages')

        @include('home.partials.references')
    </main>

</x-layouts.app>
