@php($heroImage = $slides->first()?->backgroundImage())
<x-layouts.app
    :preload-image="$heroImage['src'] ?? null" :preload-srcset="$heroImage['srcset'] ?? null" preload-sizes="100vw"
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
>

    <main id="ana-icerik">
        @include('home.partials.slider')

        <div class="relative isolate bg-mist pt-5 sm:pt-8">
            @if($slides->isNotEmpty())
                <div class="absolute inset-x-0 top-0 -z-10 h-16 bg-ink sm:h-24" aria-hidden="true"></div>
            @endif
            <div class="site-container">
                <div @class([
                    'grid overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm',
                    'lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]' => $announcements->isNotEmpty(),
                ])>
                    @include('home.partials.about')
                    @include('home.partials.announcements')
                </div>
            </div>
        </div>

        @include('home.partials.categories')

        @include('home.partials.advantages')

        @include('home.partials.references')
    </main>

</x-layouts.app>
