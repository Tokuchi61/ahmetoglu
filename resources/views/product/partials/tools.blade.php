@php
    $address = route('product.show', $product->slug);
    $message = rawurlencode($product->name.' hakkında bilgi almak istiyorum. '.$address);
@endphp
<div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-4 text-sm font-semibold text-ink print:hidden" data-product-tools>
    @if($whatsappUrl)
        <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 hover:border-electric hover:text-electric" href="{{ $whatsappUrl }}?text={{ $message }}" rel="noopener noreferrer" target="_blank">WhatsApp ile sor<span class="sr-only"> (yeni sekmede açılır)</span></a>
    @endif
    @if($productSettings->show_code && filled($product->product_code))
        <button type="button" class="min-h-10 cursor-pointer rounded-lg border border-slate-200 bg-white px-3 hover:border-electric hover:text-electric" aria-describedby="product-copy-status" data-copy="{{ $product->product_code }}">Ürün kodunu kopyala</button>
    @endif
    <button class="min-h-10 cursor-pointer rounded-lg border border-slate-200 bg-white px-3 hover:border-electric hover:text-electric" type="button" data-print>Yazdır</button>
    @if($productSettings->show_share)
        <details class="group w-full rounded-xl border border-slate-200 bg-slate-50">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-3 [&::-webkit-details-marker]:hidden"><span class="flex items-center gap-2"><x-ui.icon name="share" class="size-4 text-electric" /> Ürünü paylaş</span><x-ui.icon name="chevron" class="size-4 group-open:rotate-90" /></summary>
            <div class="flex flex-wrap gap-2 border-t border-slate-200 p-3 text-electric">
                <button type="button" class="min-h-10 cursor-pointer rounded-lg border border-blue-200 bg-blue-50 px-3 hover:border-electric" data-copy="{{ $address }}">Bağlantıyı kopyala</button>
                @foreach(['WhatsApp' => 'https://wa.me/?text=', 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=', 'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=', 'X' => 'https://twitter.com/intent/tweet?url='] as $network => $url)
                    <a class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-3 hover:border-electric hover:underline" href="{{ $url.rawurlencode($address) }}" target="_blank" rel="noopener noreferrer">{{ $network }}<span class="sr-only"> (yeni sekmede açılır)</span></a>
                @endforeach
            </div>
        </details>
    @endif
    <span id="product-copy-status" role="status" class="w-full text-ink wrap-anywhere select-all empty:hidden"></span>
</div>
