@if(filled($product->specifications))
    <section id="ozellikler" aria-labelledby="specifications-title" class="mt-6 scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:mt-8">
        <h2 id="specifications-title" class="flex items-center gap-3 border-b border-slate-200 px-5 py-4 text-xl font-semibold sm:px-7">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-electric"><x-ui.icon name="specifications" class="size-5" /></span>
            Teknik özellikler
        </h2>
        <dl class="grid gap-px bg-slate-200 sm:grid-cols-2">
            @foreach($product->specifications as $attribute)
                <div class="grid content-start gap-1 bg-white px-5 py-3.5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] lg:gap-4">
                    <dt class="min-w-0 text-sm font-semibold wrap-anywhere text-slate-600">{{ $attribute['name'] }}</dt>
                    <dd class="min-w-0 text-sm font-medium wrap-anywhere text-ink">{{ $attribute['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
