@props(['href', 'variant' => 'primary'])
<a href="{{ $href }}" {{ $attributes->class([
    'inline-flex min-h-12 items-center justify-center gap-3 rounded-md px-6 py-3.5 text-sm font-semibold transition-colors duration-200',
    'bg-electric text-white hover:bg-blue-800' => $variant === 'primary',
    'bg-white text-ink hover:bg-blue-50' => $variant === 'white',
    'border border-white/40 text-white hover:bg-white/10' => $variant === 'outline',
]) }}>{{ $slot }}<x-site.icon class="size-4 shrink-0" /></a>
