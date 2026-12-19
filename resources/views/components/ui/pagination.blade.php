@if($paginator->hasPages())
    <nav aria-label="Ürün sayfaları" class="flex justify-center">
        <div class="flex items-center justify-center gap-1">
            @if($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Önceki sayfa" class="page-link gap-1 px-2"><x-ui.icon name="chevron" class="size-4 rotate-180" /> Önceki</a>
            @endif
            <span class="px-1 text-xs sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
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
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Sonraki sayfa" class="page-link"><x-ui.icon name="chevron" class="size-4" /> Sonraki</a>
            @endif
        </div>
    </nav>
@endif
