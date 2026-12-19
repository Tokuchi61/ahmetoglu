@if($product->getMedia('documents')->isNotEmpty())
    <section class="mt-6 border-t border-slate-200 pt-5">
        <h2 class="text-lg font-semibold">Teknik belgeler</h2>
        <ul class="mt-2 divide-y divide-slate-100">
            @foreach($product->getMedia('documents') as $document)
                <li><a class="flex justify-between gap-4 py-3 text-sm font-semibold text-electric hover:underline" href="{{ $document->getUrl() }}" download>
                    {{ $document->name }} <span class="shrink-0 text-slate-600">PDF · {{ ceil($document->size / 1024) }} KB</span>
                </a></li>
            @endforeach
        </ul>
    </section>
@endif
