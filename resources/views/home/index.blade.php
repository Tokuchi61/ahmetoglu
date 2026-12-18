<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>

    <main id="ana-icerik">
        @include('home.partials.slider')

        @include('home.partials.categories')

        @include('home.partials.about')

        @include('home.partials.featured-products')

        @include('home.partials.advantages')

        @include('home.partials.references')

        @include('home.partials.contact')
    </main>

</x-layouts.app>
