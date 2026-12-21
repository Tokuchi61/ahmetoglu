@if($references->isNotEmpty())
    <section id="referanslar" aria-labelledby="references-title" class="section-space border-t border-slate-200 bg-white">
        <div class="site-container" data-reference-rail>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 sm:mb-8">
                <h2 id="references-title" class="section-title">Referanslar</h2>
                <a href="{{ route('reference.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-slate-200 bg-mist px-3.5 text-sm font-semibold text-electric hover:border-electric">
                    Tüm referanslar <x-ui.icon class="size-4" />
                </a>
            </div>
            <div class="relative px-11 sm:px-14">
                <div data-reference-controls hidden class="pointer-events-none absolute inset-0 items-center justify-between [&:not([hidden])]:flex">
                    <button type="button" data-reference-step="-1" aria-label="Önceki referanslar" aria-controls="reference-list" class="pointer-events-auto grid size-9 place-items-center rounded-full border border-slate-300 bg-white text-ink hover:border-electric hover:text-electric sm:size-11">
                        <x-ui.icon name="chevron" class="size-4 rotate-180" />
                    </button>
                    <button type="button" data-reference-step="1" aria-label="Sonraki referanslar" aria-controls="reference-list" class="pointer-events-auto grid size-9 place-items-center rounded-full border border-slate-300 bg-white text-ink hover:border-electric hover:text-electric sm:size-11">
                        <x-ui.icon name="chevron" class="size-4" />
                    </button>
                </div>
                <ul id="reference-list" data-reference-track tabindex="0" aria-labelledby="references-title" class="grid auto-cols-[min(20rem,94%)] grid-flow-col gap-4 overflow-x-auto px-1 py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:auto-cols-[calc((100%-1rem)/2)] lg:auto-cols-[calc((100%-2rem)/3)]">
                    @foreach($references as $reference)
                        <li class="flex min-w-0 [&>article]:w-full">
                            <x-reference.card :reference="$reference" heading="h3" featured />
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endif
