<article>
    <div class="grid items-start gap-6 lg:grid-cols-[1.06fr_1fr] lg:gap-8">
        @include('product.partials.gallery', ['fallback' => $branding->imageUrl('default_product_image')])
        <section aria-labelledby="product-info-title" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 id="product-info-title" class="mb-4 text-2xl font-semibold tracking-tight">Ürün bilgileri</h2>
            @if($categories->isNotEmpty())
                <nav aria-label="Ürün kategorileri" class="mb-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="mb-1 flex items-center gap-2 text-xs font-semibold text-slate-600"><x-ui.icon name="layers" class="size-4" /> Kategoriler</p>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1">
                        @foreach($categories as $group)
                            <li><a class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-electric hover:underline" href="{{ route('category.show', $group->slug) }}">{{ $group->name }}<x-ui.icon name="chevron" class="size-3 shrink-0" /></a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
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
                <div class="mt-6 flex flex-col gap-2.5 border-t border-slate-200 pt-5 sm:flex-row sm:flex-wrap">
                    @if($productSettings->show_quote)
                        <a href="{{ route('contact.show', ['product_id' => $product->id]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-electric px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"><x-ui.icon name="chat" class="size-5" /> Teklif al</a>
                    @endif
                    @if($product->specifications->isNotEmpty())
                        <a href="#ozellikler" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink hover:border-electric hover:text-electric"><x-ui.icon name="layers" class="size-5" /> Teknik özellikler <x-ui.icon name="chevron" class="size-4 rotate-90" /></a>
                    @endif
                </div>
            @endif
            @include('product.partials.tools')
            @include('product.partials.documents')
        </section>
    </div>
    @include('product.partials.attributes')
</article>
