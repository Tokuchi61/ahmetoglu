<x-filament-panels::page>
    @foreach ($fileGroups as $heading => $files)
        <x-filament::section :heading="$heading">
            @if ($files === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">Bu klasörde henüz dosya yok.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($files as $filename)
                        <li class="break-all">{{ $filename }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
