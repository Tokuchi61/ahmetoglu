@php($filtersActive = $sort !== $productSettings->default_sort || $size !== $productSettings->per_page || filled($search))
@php($resetUrl = $category ? route('category.show', $category->slug) : route('product.index'))
<form method="get" role="search" aria-label="Ürün arama ve sıralama" action="{{ $resetUrl }}"
    class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/60 p-3 sm:px-6 sm:py-4 xl:flex-row xl:items-end">
    @if($productSettings->search_enabled)
        <div class="flex min-w-0 items-end gap-2 xl:flex-1">
            <label class="min-w-0 flex-1 text-sm font-semibold">Ürün ara
                <span class="relative mt-1 block">
                    <x-ui.icon name="search" class="pointer-events-none absolute top-3 left-3 size-5 text-slate-500" />
                    <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Ürün adı veya kodu" class="catalog-input pl-10">
                </span>
            </label>
            <button class="min-h-11 cursor-pointer rounded-lg bg-electric px-4 text-sm font-semibold text-white hover:bg-blue-800">Ara</button>
        </div>
    @endif
    <details data-catalog-filters data-active="{{ $filtersActive ? 'true' : 'false' }}" @if($filtersActive) open @endif class="min-w-0 rounded-lg border border-slate-200 bg-white xl:flex-[2] xl:border-0 xl:bg-transparent">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-3 text-sm font-semibold xl:hidden [&::-webkit-details-marker]:hidden">
            <span>Sıralama ve filtreler<span class="mt-0.5 block text-xs font-normal text-slate-600">{{ $sorts[$sort] }} · {{ $size }} ürün{{ $filtersActive ? ' · Filtre etkin' : '' }}</span></span> <x-ui.icon name="chevron" class="size-4 rotate-90" />
        </summary>
        <div class="grid items-end gap-3 border-t border-slate-200 p-3 sm:grid-cols-2 xl:grid-cols-[minmax(7rem,1fr)_minmax(6rem,0.8fr)_auto_auto] xl:border-0 xl:p-0">
            <label class="text-sm font-semibold xl:min-w-0">Sıralama
                <select name="sort" class="catalog-input mt-1">
                    @foreach($sorts as $key => $label)<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-semibold xl:min-w-0">Sayfa başına
                <select name="per_page" class="catalog-input mt-1">
                    @foreach($sizes as $option)<option value="{{ $option }}" @selected($option === $size)>{{ $option }} ürün</option>@endforeach
                </select>
            </label>
            <button class="min-h-11 cursor-pointer rounded-lg bg-electric px-3 text-sm font-semibold text-white hover:bg-blue-800">Uygula</button>
            <a href="{{ $resetUrl }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 text-sm font-medium hover:text-electric"><x-ui.icon name="reset" class="size-4" /> Filtreleri temizle</a>
            @if($category)<a href="{{ route('product.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-electric sm:col-span-2 xl:col-span-full">Tüm kategoriler</a>@endif
        </div>
    </details>
</form>
