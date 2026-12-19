<article>
    <div class="grid items-start gap-6 lg:grid-cols-[1.06fr_1fr] lg:gap-8">
        @include('product.partials.gallery', ['fallback' => $branding->imageUrl('default_product_image')])
        <section data-product-info aria-labelledby="product-info-title" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h1 id="product-info-title" class="mb-5 text-2xl leading-tight font-bold tracking-tight text-balance sm:text-3xl">{{ $product->name }}</h1>
            @if($categories->isNotEmpty())
                <nav aria-label="Ürün grupları" class="mb-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="mb-1 flex items-center gap-2 text-xs font-semibold text-slate-600"><x-ui.icon name="layers" class="size-4" /> Ürün grubu</p>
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
                    <dd class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 font-semibold text-ink">
                        <button type="button" data-copy="{{ $product->product_code }}" aria-label="Ürün kodunu kopyala" class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-md px-2 text-xs text-electric hover:bg-blue-50 print:hidden"><x-ui.icon name="copy" class="size-4" /> Kopyala</button>
                        <span class="wrap-anywhere">{{ $product->product_code }}</span>
                    </dd>
                </dl>
            @endif
            <p data-copy-status role="status" class="mt-2 text-sm text-slate-700 select-all empty:hidden print:hidden"></p>
            @if(filled($product->getRawOriginal('short_description')))
                <p class="mt-6 font-medium leading-7 text-ink">{{ $product->short_description }}</p>
            @endif
            @if($content)<div class="page-content mt-4">{!! $content !!}</div>@endif
            @include('product.partials.tools')
            @include('product.partials.documents')
        </section>
    </div>
    @include('product.partials.attributes')
</article>
