<x-layouts.app
    :general="$general" :branding="$branding" :seo="$seo" :metadata="$metadata" :schema="$schema"
    :navigation-pages="$navigationPages" :footer-pages="$footerPages" :catalog-groups="$catalogGroups"
    :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks"
    :error-title="trim($__env->yieldContent('title'))"
>
    <main id="ana-icerik" class="site-container flex min-h-[50vh] items-center py-12 sm:py-20">
        <section class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10" aria-labelledby="error-title">
            <p class="mb-3 text-sm font-semibold text-electric">@yield('code')</p>
            <h1 id="error-title" class="text-2xl font-semibold text-ink sm:text-3xl">@yield('title')</h1>
            <p class="mt-4 max-w-2xl leading-8 text-slate-600">@yield('description')</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-ui.button :href="route('home')">Ana sayfaya dön</x-ui.button>
                <x-ui.button :href="route('product.index')">Ürünlere göz at</x-ui.button>
            </div>
        </section>
    </main>
</x-layouts.app>
