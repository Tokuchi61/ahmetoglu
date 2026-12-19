<aside id="kategoriler" class="min-w-0 rounded-xl border border-slate-200">
    <details open data-categories data-selected="{{ $category ? 'true' : 'false' }}" class="group">
        <summary class="flex min-h-14 list-none items-center gap-3 border-b border-slate-200 px-5 font-semibold [&::-webkit-details-marker]:hidden">
            <x-ui.icon name="layers" class="size-5 text-electric" /> <span class="min-w-0">Kategoriler @if($category)<span class="mt-0.5 block text-xs font-normal wrap-anywhere text-slate-600">{{ $category->name }}</span>@endif</span>
            <x-ui.icon name="chevron" class="ml-auto size-4 group-open:rotate-90" />
        </summary>
        <nav aria-label="Ürün kategorileri" class="p-2">
            <a class="catalog-category" href="{{ route('product.index', $filters) }}" @if(!$category) aria-current="page" @endif>Tüm ürünler</a>
            @include('category.partials.tree', ['parent' => 0])
            @if($roots->hasPages())
                <div class="mt-2 flex items-center justify-between gap-2 border-t border-slate-200 pt-2 text-sm">
                    @if($roots->previousPageUrl())
                        <a class="page-link" href="{{ $roots->previousPageUrl() }}" aria-label="Önceki kategoriler"><x-ui.icon name="chevron" class="size-4 rotate-180" /></a>
                    @endif
                    <span class="mx-auto">Kategoriler {{ $roots->currentPage() }} / {{ $roots->lastPage() }}</span>
                    @if($roots->nextPageUrl())
                        <a class="page-link" href="{{ $roots->nextPageUrl() }}" aria-label="Sonraki kategoriler"><x-ui.icon name="chevron" class="size-4" /></a>
                    @endif
                </div>
            @endif
        </nav>
    </details>
</aside>
