@if($announcements->isNotEmpty())
    <section aria-labelledby="announcements-title" class="border-b border-slate-200 bg-white py-10 sm:py-12">
        <div class="site-container">
            <h2 id="announcements-title" class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Duyurular</h2>
            <ul class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($announcements as $announcement)
                    <li class="flex min-w-0 items-start gap-4 rounded-xl border border-slate-200 bg-mist p-5 sm:p-6">
                        <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-white text-electric">
                            @svg($announcement->displayIcon(), 'size-6', ['aria-hidden' => 'true'])
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold leading-6 text-ink wrap-anywhere">{{ $announcement->title }}</h3>
                            <p class="mt-2 text-sm leading-7 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $announcement->description }}</p>
                            @if($linkUrl = $announcement->linkUrl())
                                <a href="{{ $linkUrl }}" class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">
                                    {{ $announcement->link_label ?: 'Detayları görüntüle' }}
                                    <x-ui.icon class="size-4 shrink-0" />
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
