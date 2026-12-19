@if($references->isNotEmpty())
    <section id="referanslar" aria-labelledby="references-title" class="section-space bg-mist">
        <div class="site-container">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h2 id="references-title" class="section-title">Referanslar</h2>
                <a href="{{ route('reference.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">
                    Tüm referanslar <x-ui.icon class="size-4" />
                </a>
            </div>
            <div class="grid gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                @foreach($references as $reference)
                    <x-reference.card :reference="$reference" heading="h3" />
                @endforeach
            </div>
        </div>
    </section>
@endif
