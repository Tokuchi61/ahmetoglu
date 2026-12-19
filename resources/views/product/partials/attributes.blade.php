@if($product->specifications->isNotEmpty())
    <section id="ozellikler" class="mt-6 rounded-2xl border border-slate-200 site-panel-gradient p-5 shadow-sm sm:p-7 lg:mt-8">
        <h2 class="mb-5 text-2xl font-semibold">Teknik özellikler</h2>
        <dl class="overflow-hidden rounded-xl border border-slate-200">
            @foreach($product->specifications as $attribute)
                <div class="grid grid-cols-[2fr_3fr] gap-5 px-5 py-4 odd:bg-mist sm:grid-cols-[1fr_2fr]">
                    <dt class="font-semibold">{{ $attribute->name }}</dt>
                    <dd>{{ $attribute->value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
