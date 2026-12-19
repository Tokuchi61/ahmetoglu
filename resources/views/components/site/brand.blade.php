@props(['name', 'logo' => null, 'light' => false])
<a href="{{ route('home') }}" {{ $attributes->class('inline-flex min-h-11 items-center gap-2.5') }} aria-label="{{ $name }} ana sayfa">
    @if($logo)
        <img src="{{ $logo }}" alt="{{ $name }}" width="200" height="56" class="w-auto max-w-full object-contain {{ $light ? 'h-14 sm:h-16 lg:h-18' : 'h-14 sm:h-16' }}" />
    @else
        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md sm:size-10', 'bg-electric text-white' => ! $light, 'bg-signal text-ink' => $light])><x-ui.icon name="bolt" class="size-7" /></span>
        <span @class(['min-w-0 truncate text-xl font-bold tracking-tight sm:text-2xl', 'text-white' => $light, 'text-ink' => ! $light])>{{ $name }}</span>
    @endif
</a>
