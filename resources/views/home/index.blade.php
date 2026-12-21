@php($heroImage = $slides->first()?->backgroundImage())
<x-layouts.app
    :preload-image="$heroImage['src'] ?? null" :preload-srcset="$heroImage['srcset'] ?? null" preload-sizes="100vw"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>

    <main id="ana-icerik">
        @include('home.partials.slider')

        <div class="border-b border-slate-200 bg-white py-12 md:py-16">
            <div @class(['site-container grid gap-8', 'lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] lg:gap-12' => $announcements->isNotEmpty()])>
                @include('home.partials.about')
                @include('home.partials.announcements')
            </div>
        </div>

        @include('home.partials.categories')

        @include('home.partials.advantages')

        @include('home.partials.references')
    </main>

</x-layouts.app>
