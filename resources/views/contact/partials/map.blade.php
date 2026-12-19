@if($mapEmbed)
    <section aria-labelledby="contact-map-title" class="site-container pb-16">
        <div class="rounded-2xl border border-slate-200 site-panel-gradient p-4 shadow-sm sm:p-7">
            <h2 id="contact-map-title" class="mb-5 flex items-center gap-3 text-2xl font-semibold">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-electric"><x-ui.icon name="pin" class="size-5" /></span>
                Bizi ziyaret edin
            </h2>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-mist [&_iframe]:block [&_iframe]:h-[28rem] sm:[&_iframe]:h-[34rem] lg:[&_iframe]:h-[38rem] [&_iframe]:w-full">
                {!! $mapEmbed !!}
            </div>
        </div>
    </section>
@endif
