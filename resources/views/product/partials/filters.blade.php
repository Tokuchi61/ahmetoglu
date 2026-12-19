<form method="get" role="search" aria-label="Ürün arama ve sıralama" action="{{ $category ? route('category.show', $category->slug) : route('product.index') }}"
    class="grid grid-cols-2 items-end gap-3 border-t border-slate-200 bg-slate-50/60 p-4 sm:px-6 sm:py-5 lg:grid-cols-[minmax(12rem,1fr)_12rem_9rem_auto_auto]">
    @if($productSettings->search_enabled)
    <label class="col-span-2 text-sm font-semibold lg:col-span-1">
        Ürün ara
        <span class="relative mt-2 block">
            <x-ui.icon name="search" class="pointer-events-none absolute top-3 left-3 size-5 text-slate-500" />
            <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Ürün adı veya kodu" class="catalog-input pl-10">
        </span>
    </label>
    @endif
    <label class="col-span-2 text-sm font-semibold min-[420px]:col-span-1">Sıralama
        <select name="sort" class="catalog-input mt-2">
            @foreach($sorts as $key => $label)<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>@endforeach
        </select>
    </label>
    <label class="col-span-2 text-sm font-semibold min-[420px]:col-span-1">Sayfa başına
        <select name="per_page" class="catalog-input mt-2">
            @foreach($sizes as $option)<option value="{{ $option }}" @selected($option === $size)>{{ $option }} ürün</option>@endforeach
        </select>
    </label>
    <button class="min-h-11 cursor-pointer rounded-lg bg-electric px-2 sm:px-6 text-sm font-semibold text-white hover:bg-blue-800">Uygula</button>
    <a href="{{ route('product.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 px-1 text-center text-sm font-medium hover:text-electric sm:px-3">
        <x-ui.icon name="reset" class="size-4 shrink-0" /> Filtreleri temizle
    </a>
</form>
