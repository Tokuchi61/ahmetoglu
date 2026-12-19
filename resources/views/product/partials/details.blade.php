<article>
    <div class="grid items-start gap-6 lg:grid-cols-[1.06fr_1fr] lg:gap-8">
        @include('product.partials.gallery', ['fallback' => $branding->imageUrl('default_product_image')])
        <section data-product-info aria-labelledby="product-info-title" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h1 id="product-info-title" class="mb-5 text-2xl leading-tight font-bold tracking-tight text-balance sm:text-3xl">{{ $product->name }}</h1>
            @if($categories->isNotEmpty())
                <dl class="grid grid-cols-[6.25rem_minmax(0,1fr)] items-center gap-2 rounded-xl bg-mist px-4 py-3 text-sm">
                    <dt class="flex items-center gap-1.5 text-slate-600"><x-ui.icon name="layers" class="size-4 shrink-0" /> Ürün grubu</dt>
                    <dd class="flex min-w-0 items-center gap-2">
                        <x-ui.icon name="chevron" class="size-3 shrink-0 text-slate-500" />
                        <ul class="flex min-w-0 flex-wrap gap-x-4 gap-y-1">
                            @foreach($categories as $group)
                                <li class="min-w-0"><a class="inline-flex min-h-9 min-w-0 items-center gap-1.5 text-sm font-semibold text-electric hover:underline" href="{{ route('category.show', $group->slug) }}"><span class="min-w-0 wrap-anywhere">{{ $group->name }}</span></a></li>
                            @endforeach
                        </ul>
                    </dd>
                </dl>
            @endif
            @if($productSettings->show_code && filled($product->product_code))
                <dl class="mt-3 grid grid-cols-[6.25rem_minmax(0,1fr)] items-center gap-2 rounded-xl bg-mist px-4 py-3 text-sm">
                    <dt class="flex items-center gap-1.5 text-slate-600"><x-ui.icon name="tag" class="size-4 shrink-0" /> Ürün kodu</dt>
                    <dd class="flex min-w-0 items-center gap-2 font-semibold text-ink">
                        <x-ui.icon name="chevron" class="size-3 shrink-0 text-slate-500" />
                        <span class="min-w-0 flex-1 wrap-anywhere">{{ $product->product_code }}</span>
                        <button type="button" data-copy="{{ $product->product_code }}" aria-label="Ürün kodunu kopyala" class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-md px-2 text-xs text-electric hover:bg-blue-50 print:hidden"><x-ui.icon name="copy" class="size-4" /> Kopyala</button>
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
