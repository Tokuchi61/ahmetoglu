@php($heroImage = $slides->first()?->backgroundImage())
<x-layouts.app
    :preload-image="$heroImage['src'] ?? null" :preload-srcset="$heroImage['srcset'] ?? null" preload-sizes="100vw"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>

    <main id="ana-icerik">
        @include('home.partials.slider')

        <div class="section-space border-b border-slate-200 bg-white">
            <div @class([
                'site-container grid items-start gap-9 lg:gap-12',
                'lg:grid-cols-[minmax(0,5fr)_minmax(0,2fr)]' => $announcements->isNotEmpty(),
            ])>
                @include('home.partials.about')
                @include('home.partials.announcements')
            </div>
        </div>

        @include('home.partials.categories')

        @include('home.partials.advantages')

        @include('home.partials.references')
    </main>

</x-layouts.app>
