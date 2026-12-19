@php
    $address = route('product.show', $product->slug);
    $message = rawurlencode($product->name.' hakkında bilgi almak istiyorum. '.$address);
    $secondary = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-semibold text-ink hover:border-electric hover:text-electric';
@endphp

<div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-4 print:hidden" data-product-tools>
    @if($productSettings->show_quote)
        <a href="{{ route('contact.show', ['product_id' => $product->id]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-electric px-4 text-sm font-semibold text-white hover:bg-blue-800"><x-ui.icon name="chat" class="size-4" /> Teklif al</a>
    @endif
    @if($product->specifications->isNotEmpty())
        <a href="#ozellikler" class="{{ $secondary }}"><x-ui.icon name="specifications" class="size-4" /> Teknik özellikler</a>
    @endif
    @if($whatsappUrl)
        <a class="{{ $secondary }}" href="{{ $whatsappUrl }}?text={{ $message }}" rel="noopener noreferrer" target="_blank"><x-ui.icon name="whatsapp" class="size-4" /> WhatsApp ile sor<span class="sr-only"> (yeni sekmede açılır)</span></a>
    @endif
    <button class="{{ $secondary }}" type="button" data-print>Yazdır</button>
    @if($productSettings->show_share)
        <button type="button" class="{{ $secondary }}" data-share-open aria-haspopup="dialog" aria-controls="product-share-dialog">
            <x-ui.icon name="share" class="size-4" /> Ürünü paylaş
        </button>
        <dialog id="product-share-dialog" data-share-dialog aria-labelledby="product-share-title"
            class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-ink shadow-xl backdrop:bg-ink/65">
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 id="product-share-title" class="text-xl font-bold tracking-tight">Ürünü paylaş</h2>
                        <p class="mt-1 text-sm text-slate-600 wrap-anywhere">{{ $product->name }}</p>
                    </div>
                    <form method="dialog">
                        <button type="submit" autofocus aria-label="Paylaşım penceresini kapat" class="grid size-11 cursor-pointer place-items-center rounded-lg bg-mist hover:bg-blue-50 hover:text-electric"><x-ui.icon name="close" class="size-5" /></button>
                    </form>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    @foreach([
                        ['WhatsApp', 'whatsapp', 'https://wa.me/?text='],
                        ['Facebook', 'facebook', 'https://www.facebook.com/sharer/sharer.php?u='],
                        ['LinkedIn', 'linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url='],
                        ['X', 'x', 'https://twitter.com/intent/tweet?url='],
                    ] as [$network, $icon, $url])
                        <a class="{{ $secondary }}" href="{{ $url.rawurlencode($address) }}" target="_blank" rel="noopener noreferrer"><x-ui.icon :name="$icon" class="size-4 shrink-0" /> {{ $network }}<span class="sr-only"> (yeni sekmede açılır)</span></a>
                    @endforeach
                </div>
                <div class="mt-5 rounded-xl bg-mist p-3">
                    <label for="product-share-url" class="text-xs font-semibold text-slate-600">Ürün bağlantısı</label>
                    <input id="product-share-url" type="url" value="{{ $address }}" readonly class="mt-1 block min-h-11 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                    <button type="button" data-copy="{{ $address }}" class="mt-2 inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-electric px-3 text-sm font-semibold text-white hover:bg-blue-800"><x-ui.icon name="copy" class="size-4" /> Bağlantıyı kopyala</button>
                    <p data-copy-status role="status" class="mt-2 text-sm select-all wrap-anywhere empty:hidden"></p>
                </div>
            </div>
        </dialog>
    @endif
</div>
