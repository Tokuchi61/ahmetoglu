<section aria-labelledby="announcements-title" class="min-w-0 border-t border-slate-200 pt-6 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6">
    <h2 id="announcements-title" class="mb-4 text-xl font-semibold tracking-tight text-ink sm:text-2xl">Duyurular</h2>
    @if($announcements->isNotEmpty())
        <ul class="divide-y divide-slate-200">
            @foreach($announcements as $announcement)
                <li class="grid grid-cols-[2.25rem_minmax(0,1fr)] items-start gap-x-3 py-4 first:pt-0 last:pb-0">
                    <span class="flex size-9 items-center justify-center rounded-full bg-blue-50 text-electric [&>svg]:block [&>svg]:size-[1.125rem] [&>svg]:shrink-0">
                        @svg($announcement->displayIcon(), '', ['aria-hidden' => 'true', 'focusable' => 'false'])
                    </span>
                    <div class="min-w-0 pt-1.5">
                        <h3 class="text-base font-semibold leading-6 text-ink wrap-anywhere">{{ $announcement->title }}</h3>
                        <p class="mt-1 text-sm leading-6 whitespace-pre-line text-slate-600 wrap-anywhere">{{ $announcement->description }}</p>
                        @if($linkUrl = $announcement->linkUrl())
                            <a href="{{ $linkUrl }}" class="mt-1 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline">
                                <span class="min-w-0 wrap-anywhere">{{ $announcement->link_label ?: 'Detayları görüntüle' }}</span>
                                <x-ui.icon class="size-4 shrink-0" />
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="flex items-center gap-3 rounded-lg bg-mist p-4 text-sm leading-6 text-slate-600">
            <x-ui.icon name="info" class="size-5 shrink-0 text-electric" />
            Henüz yayımlanmış duyuru yok.
        </p>
    @endif
</section>
