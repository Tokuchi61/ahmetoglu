@props(['product', 'categories', 'content', 'branding'])
<article>
    <div class="grid items-start gap-8 lg:grid-cols-[1.06fr_1fr] lg:gap-14">
        <x-site.product-gallery :product="$product" :fallback="$branding->imageUrl('default_product_image')" />
        <div class="min-w-0 lg:pt-4">
            <div class="flex flex-wrap gap-3 text-sm font-semibold text-electric">
                @foreach($categories as $group)
                    <a class="hover:underline" href="{{ route('catalog.index', $group->slug) }}">{{ $group->name }}</a>
                @endforeach
            </div>
            <h1 class="mt-3 text-3xl text-balance leading-tight font-semibold tracking-tight sm:text-4xl">{{ $product->name }}</h1>
            @if(filled($product->product_code))
                <p class="mt-4 text-sm text-slate-600">Ürün kodu · <span class="font-semibold text-ink">{{ $product->product_code }}</span></p>
            @endif
            @if(filled($product->getRawOriginal('short_description')))
                <p class="mt-6 text-lg leading-8">{{ $product->short_description }}</p>
            @endif
            @if($content)<div class="page-content mt-4">{!! $content !!}</div>@endif
            <div class="mt-8 flex flex-wrap items-center gap-5 border-t border-slate-200 pt-7">
                <x-site.button :href="route('contact.show', ['product_id' => $product->id])" class="min-w-44">Teklif al</x-site.button>
                @if($product->specifications->isNotEmpty())
                    <a href="#ozellikler" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:text-electric">Teknik özellikler <x-site.icon class="size-4 rotate-90" /></a>
                @endif
            </div>
        </div>
    </div>
    @if($product->specifications->isNotEmpty())
        <section id="ozellikler" class="mt-10 border-t border-slate-200 pt-8 lg:mt-14">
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
</article>
