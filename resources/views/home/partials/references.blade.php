@if($references->isNotEmpty())
    <section id="referanslar" aria-labelledby="references-title" class="border-t border-slate-200 bg-white py-12 md:py-18">
        <div class="site-container grid gap-7 lg:grid-cols-[minmax(12rem,1fr)_3fr] lg:gap-10">
            <div>
                <h2 id="references-title" class="section-title">Referanslar</h2>
                <a href="{{ route('reference.index') }}" class="mt-2 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">
                    Tüm referanslar <x-ui.icon class="size-4" />
                </a>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($references as $reference)
                    <x-reference.card :reference="$reference" heading="h3" />
                @endforeach
            </div>
        </div>
    </section>
@endif
