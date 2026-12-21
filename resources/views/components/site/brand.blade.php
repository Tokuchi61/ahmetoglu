@props(['name', 'logo' => null, 'image' => null, 'light' => false])
<a href="{{ route('home') }}" {{ $attributes->class('inline-flex min-h-11 items-center gap-2.5') }} aria-label="{{ $name }} ana sayfa">
    @if($logo)
        <img src="{{ $image['src'] ?? $logo }}" @if($image['srcset'] ?? null) srcset="{{ $image['srcset'] }}" sizes="{{ $light ? '(min-width: 1024px) 294px, 240px' : '(min-width: 640px) 216px, 200px' }}" @endif alt="{{ $name }}" width="{{ ($image['width'] ?? 0) ?: 200 }}" height="{{ ($image['height'] ?? 0) ?: 56 }}" class="w-auto max-w-full object-contain {{ $light ? 'h-14 sm:h-16 lg:h-18' : 'h-14 sm:h-16' }}" />
    @else
        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md sm:size-10', 'bg-electric text-white' => ! $light, 'bg-signal text-ink' => $light])><x-ui.icon name="bolt" class="size-7" /></span>
        <span @class(['min-w-0 truncate text-xl font-bold tracking-tight sm:text-2xl', 'text-white' => $light, 'text-ink' => ! $light])>{{ $name }}</span>
    @endif
</a>
