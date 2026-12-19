@if($product->specifications->isNotEmpty())
    <section id="ozellikler" aria-labelledby="specifications-title" class="mt-6 scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:mt-8">
        <h2 id="specifications-title" class="flex items-center gap-3 border-b border-slate-200 px-5 py-4 text-xl font-semibold sm:px-7">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-electric"><x-ui.icon name="specifications" class="size-5" /></span>
            Teknik özellikler
        </h2>
        <dl class="divide-y divide-slate-100">
            @foreach($product->specifications as $attribute)
                <div class="grid gap-1 px-5 py-3.5 odd:bg-slate-50/70 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] sm:gap-5 sm:px-7">
                    <dt class="text-sm font-semibold text-slate-600">{{ $attribute->name }}</dt>
                    <dd class="min-w-0 text-sm font-medium wrap-anywhere text-ink">{{ $attribute->value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
