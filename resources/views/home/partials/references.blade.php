@if($references->isNotEmpty())
    <section id="referanslar" aria-labelledby="references-title" class="section-space border-y border-blue-100 bg-blue-100/60">
        <div class="site-container" data-reference-rail>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 sm:mb-8">
                <h2 id="references-title" class="section-title">Referanslar</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('reference.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-slate-200 bg-white px-3.5 text-sm font-semibold text-electric hover:border-electric">
                        Tüm referanslar <x-ui.icon class="size-4" />
                    </a>
                    <div data-reference-controls hidden class="items-center gap-2 [&:not([hidden])]:flex [&>button]:bg-white [&>button[aria-pressed=true]]:bg-ink">
                        <button type="button" data-reference-pause aria-controls="reference-list" aria-label="Otomatik kaydırmayı duraklat" aria-pressed="false" class="grid size-11 place-items-center rounded-full border border-slate-300 text-ink hover:bg-mist aria-pressed:bg-ink aria-pressed:text-white">
                            <span aria-hidden="true" class="h-3.5 w-2.5 border-x-2 border-current"></span>
                        </button>
                        <button type="button" data-reference-step="-1" aria-label="Önceki referanslar" aria-controls="reference-list" class="grid size-11 place-items-center rounded-full border border-slate-300 text-ink hover:bg-mist disabled:opacity-40">
                            <x-ui.icon name="chevron" class="size-4 rotate-180" />
                        </button>
                        <button type="button" data-reference-step="1" aria-label="Sonraki referanslar" aria-controls="reference-list" class="grid size-11 place-items-center rounded-full border border-slate-300 text-ink hover:bg-mist disabled:opacity-40">
                            <x-ui.icon name="chevron" class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
            <ul id="reference-list" data-reference-track tabindex="0" aria-labelledby="references-title" class="grid auto-cols-[min(20rem,88%)] grid-flow-col snap-x snap-mandatory gap-4 overflow-x-auto px-1 py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:auto-cols-[calc((100%-1rem)/2)] lg:auto-cols-[calc((100%-2rem)/3)]">
                @foreach($references as $reference)
                    <li class="flex min-w-0 snap-start [&>article]:w-full">
                        <x-reference.card :reference="$reference" heading="h3" featured />
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
