<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :navigation-pages="$navigationPages" />
    <main id="ana-icerik" class="wrap-anywhere">
        <x-site.page-heading :title="$product->name ?? $title" />
        <div class="site-container py-10 lg:py-16">
            @if(isset($product) || isset($category) || $categories->isNotEmpty())
            <nav aria-label="Ürün grupları" class="mb-8 flex flex-wrap gap-3">
                @if(isset($product) || isset($category))
                <a class="rounded-md bg-ink px-4 py-3 font-semibold text-white" href="{{ route('catalog.index') }}">Tüm ürünler</a>
                @endif
                @if(isset($category) && $category->parent_id)
                    <a class="rounded-md bg-mist px-4 py-3 hover:text-electric" href="{{ route('catalog.index', $category->parent->slug) }}">← {{ $category->parent->name }}</a>
                @endif
                @foreach($categories as $group)
                    <a class="rounded-md bg-mist px-4 py-3 hover:text-electric" href="{{ route('catalog.index', $group->slug) }}">{{ $group->name }}</a>
                @endforeach
            </nav>
            @endif
            @isset($product)
                <article class="grid gap-10 lg:grid-cols-2">
                    <div>
                        @if($image = $product->coverUrl() ?: $branding->imageUrl('default_product_image'))
                            <img src="{{ $image }}" alt="{{ $product->name }}" width="700" height="550" class="aspect-[14/11] w-full rounded-lg bg-mist object-contain p-5">
                        @endif
                        <div class="mt-4 grid grid-cols-3 gap-3">
                            @foreach($product->getMedia('gallery')->skip(1) as $media)
                                <a href="{{ $media->getAvailableUrl(['detail']) }}">
                                    <img src="{{ $media->getAvailableUrl(['thumb']) }}" alt="{{ $product->name }} görseli {{ $loop->iteration + 1 }}" width="240" height="240" loading="lazy" class="aspect-square w-full rounded-lg bg-mist object-contain">
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="min-w-0">
                        @if(filled($product->product_code))
                            <p class="font-semibold text-electric">Ürün kodu · {{ $product->product_code }}</p>
                        @endif
                        @if(filled($product->getRawOriginal('short_description')))
                            <p class="my-5 text-lg leading-8">{{ $product->short_description }}</p>
                        @endif
                        <div class="page-content">{!! $content !!}</div>
                        @if($product->specifications->isNotEmpty())
                            <h2 class="mt-8 mb-3 text-xl font-semibold">Teknik özellikler</h2>
                            <dl>
                                @foreach($product->specifications as $attribute)
                                    <div class="grid grid-cols-2 gap-4 border-b border-slate-200 py-3">
                                        <dt class="font-medium">{{ $attribute->name }}</dt>
                                        <dd>{{ $attribute->value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        <x-site.button :href="route('contact.show')" class="mt-8">Ürün hakkında bilgi alın</x-site.button>
                    </div>
                </article>
                @if($products->isNotEmpty())<h2 class="section-title mt-14">İlgili ürünler</h2>@endif
            @else
                <p class="max-w-3xl leading-7">{{ $category?->description }}</p>
                @if($products->isEmpty())<p>Henüz sergilenen ürün yok.</p>
                    <x-site.button :href="route('contact.show')" class="mt-6">Ürünler hakkında bilgi alın</x-site.button>@endif
            @endisset
            <div class="my-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($products as $item)
                    <x-site.catalog-item :product="$item" :branding="$branding" />
                @endforeach
            </div>
            @unless(isset($product)){{ $products->links() }}@endunless
        </div>
    </main>
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" />
</x-site.layout>
