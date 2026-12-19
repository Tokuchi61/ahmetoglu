<article>
    <div class="grid items-start gap-6 lg:grid-cols-[1.06fr_1fr] lg:gap-8">
        @include('product.partials.gallery', ['fallback' => $branding->imageUrl('default_product_image')])
        <section aria-labelledby="product-info-title" class="min-w-0 rounded-2xl border border-slate-200 site-panel-gradient p-5 shadow-sm sm:p-7">
            <h2 id="product-info-title" class="mb-4 text-2xl font-semibold tracking-tight">Ürün bilgileri</h2>
            <div class="flex flex-wrap gap-2 text-sm font-semibold text-electric">
                @foreach($categories as $group)
                    <a class="inline-flex min-h-9 items-center rounded-lg border border-blue-100 bg-blue-50 px-3 py-1 hover:border-electric hover:underline" href="{{ route('category.show', $group->slug) }}">{{ $group->name }}</a>
                @endforeach
            </div>
            @if($productSettings->show_code && filled($product->product_code))
                <dl class="mt-4 flex flex-wrap items-baseline gap-x-3 rounded-xl bg-mist px-4 py-3 text-sm">
                    <dt class="text-slate-600">Ürün kodu</dt>
                    <dd class="font-semibold text-ink">{{ $product->product_code }}</dd>
                </dl>
            @endif
            @if(filled($product->getRawOriginal('short_description')))
                <p class="mt-6 font-medium leading-7 text-ink">{{ $product->short_description }}</p>
            @endif
            @if($content)<div class="page-content mt-4">{!! $content !!}</div>@endif
            @if($productSettings->show_quote || $product->specifications->isNotEmpty())
            <div class="mt-7 flex flex-wrap items-center gap-5 border-t border-slate-200 pt-7">
                @if($productSettings->show_quote)
                <x-ui.button :href="route('contact.show', ['product_id' => $product->id])" class="min-w-44">Teklif al</x-ui.button>
                @endif
                @if($product->specifications->isNotEmpty())
                    <a href="#ozellikler" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:text-electric">Teknik özellikler <x-ui.icon class="size-4 rotate-90" /></a>
                @endif
            </div>
            @endif
            @include('product.partials.tools')
            @include('product.partials.documents')
        </section>
    </div>
    @include('product.partials.attributes')
</article>
