<article>
    <div class="grid items-start gap-8 lg:grid-cols-[1.06fr_1fr] lg:gap-14">
        @include('product.partials.gallery', ['fallback' => $branding->imageUrl('default_product_image')])
        <div class="min-w-0 lg:pt-4">
            <h2 class="mb-4 text-2xl font-semibold tracking-tight">Ürün bilgileri</h2>
            <div class="flex flex-wrap gap-3 text-sm font-semibold text-electric">
                @foreach($categories as $group)
                    <a class="hover:underline" href="{{ route('category.show', $group->slug) }}">{{ $group->name }}</a>
                @endforeach
            </div>
            @if($productSettings->show_code && filled($product->product_code))
                <p class="mt-4 text-sm text-slate-600">Ürün kodu · <span class="font-semibold text-ink">{{ $product->product_code }}</span></p>
            @endif
            @if(filled($product->getRawOriginal('short_description')))
                <p class="mt-6 text-lg leading-8">{{ $product->short_description }}</p>
            @endif
            @if($content)<div class="page-content mt-4">{!! $content !!}</div>@endif
            <div class="mt-8 flex flex-wrap items-center gap-5 border-t border-slate-200 pt-7">
                @if($productSettings->show_quote)
                <x-ui.button :href="route('contact.show', ['product_id' => $product->id])" class="min-w-44">Teklif al</x-ui.button>
                @endif
                @if($product->specifications->isNotEmpty())
                    <a href="#ozellikler" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:text-electric">Teknik özellikler <x-ui.icon class="size-4 rotate-90" /></a>
                @endif
            </div>
            @include('product.partials.tools')
            @include('product.partials.documents')
        </div>
    </div>
    @include('product.partials.attributes')
</article>
