@if(filled($product->specifications))
    <section id="ozellikler" aria-labelledby="specifications-title" class="mt-6 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 lg:mt-8">
        <h2 id="specifications-title" class="mb-5 flex items-center gap-3 text-xl font-semibold">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-electric"><x-ui.icon name="specifications" class="size-5" /></span>
            Teknik özellikler
        </h2>
        <dl class="grid gap-3 sm:grid-cols-2 sm:gap-4">
            @foreach($product->specifications as $attribute)
                <div class="min-w-0 rounded-xl bg-mist px-4 py-3.5">
                    <dt class="text-xs font-medium wrap-anywhere text-slate-600">{{ $attribute['name'] }}</dt>
                    <dd class="mt-1 text-base font-semibold wrap-anywhere text-ink">{{ $attribute['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
