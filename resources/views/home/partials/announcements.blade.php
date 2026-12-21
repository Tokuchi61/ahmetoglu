@if($announcements->isNotEmpty())
    <section aria-labelledby="announcements-title" class="border-b border-slate-200 bg-white py-9 sm:py-12">
        <div class="site-container grid gap-5 lg:grid-cols-[12rem_minmax(0,1fr)] lg:gap-10">
            <h2 id="announcements-title" class="border-l-4 border-signal pl-4 text-2xl font-semibold tracking-tight text-ink lg:self-start">Duyurular</h2>
            <ul class="divide-y divide-slate-200 border-y border-slate-200">
                @foreach($announcements as $announcement)
                    <li class="flex min-w-0 items-start gap-4 py-5">
                        <span class="grid size-10 shrink-0 place-items-center rounded-md bg-mist text-electric">
                            @svg($announcement->displayIcon(), 'size-5', ['aria-hidden' => 'true'])
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold leading-6 text-ink wrap-anywhere">{{ $announcement->title }}</h3>
                            <p class="mt-1 text-sm leading-6 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $announcement->description }}</p>
                            @if($linkUrl = $announcement->linkUrl())
                                <a href="{{ $linkUrl }}" class="mt-1 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">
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
