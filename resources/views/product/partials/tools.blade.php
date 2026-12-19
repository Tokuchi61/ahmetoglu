@php
    $address = route('product.show', $product->slug);
    $message = rawurlencode($product->name.' hakkında bilgi almak istiyorum. '.$address);
@endphp
<div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold text-electric print:hidden" data-product-tools>
    @if($whatsappUrl)
        <a class="py-3 hover:underline" href="{{ $whatsappUrl }}?text={{ $message }}" rel="noopener noreferrer" target="_blank">WhatsApp ile sor</a>
    @endif
    @if($productSettings->show_code && filled($product->product_code))
        <button type="button" class="cursor-pointer py-3 hover:underline" data-copy="{{ $product->product_code }}">Ürün kodunu kopyala</button>
    @endif
    <button class="cursor-pointer py-3 hover:underline" type="button" data-print>Yazdır</button>
    @if($productSettings->show_share)
        <details class="w-full text-ink">
            <summary class="cursor-pointer py-3">Ürünü paylaş</summary>
            <div class="flex flex-wrap gap-4 rounded-lg bg-mist p-4 text-electric">
                <button type="button" class="cursor-pointer hover:underline" data-copy="{{ $address }}">Bağlantıyı kopyala</button>
                @foreach(['WhatsApp' => 'https://wa.me/?text=', 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=', 'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=', 'X' => 'https://twitter.com/intent/tweet?url='] as $network => $url)
                    <a class="hover:underline" href="{{ $url.rawurlencode($address) }}" target="_blank" rel="noopener noreferrer">{{ $network }}<span class="sr-only"> (yeni sekmede açılır)</span></a>
                @endforeach
            </div>
        </details>
    @endif
    <span role="status" class="text-ink select-all"></span>
</div>
