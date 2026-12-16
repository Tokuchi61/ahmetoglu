@if($paginator->hasPages())
    <nav aria-label="Ürün sayfaları" class="mt-9 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5">
        <p class="text-sm text-slate-600">{{ $paginator->total() }} üründen {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} arası gösteriliyor</p>
        <div class="flex w-full items-center justify-between gap-1 sm:w-auto">
            @if($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Önceki sayfa" class="page-link"><x-site.icon name="chevron" class="size-4 rotate-180" /></a>
            @endif
            <span class="px-3 text-sm sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            <div class="hidden flex-wrap items-center gap-1 sm:flex">
                @foreach($elements as $element)
                    @if(is_string($element))
                        <span aria-hidden="true">…</span>
                    @else
                        @foreach($element as $number => $url)
                            <a class="page-link" href="{{ $url }}" aria-label="{{ $number }}. sayfa" @if($number === $paginator->currentPage()) aria-current="page" @endif>{{ $number }}</a>
                        @endforeach
                    @endif
                @endforeach
            </div>
            @if($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Sonraki sayfa" class="page-link"><x-site.icon name="chevron" class="size-4" /></a>
            @endif
        </div>
    </nav>
@endif
