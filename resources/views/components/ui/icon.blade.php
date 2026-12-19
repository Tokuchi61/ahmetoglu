@props(['name' => 'arrow', 'class' => 'size-5'])
<svg {{ $attributes->class($class) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('bolt') <path d="m13 2-9 12h7l-1 8 10-13h-8l1-7Z"/> @break
        @case('phone') <path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a14 14 0 0 1-7-7l2-2-2-5Z"/> @break
        @case('whatsapp') <path d="M20.5 11.5a8.5 8.5 0 0 1-12.8 7.3L3 20l1.3-4.6a8.5 8.5 0 1 1 16.2-3.9Z"/><path d="M9 8H8v1a7 7 0 0 0 7 7h1v-1l-2-1-1 1a5 5 0 0 1-4-4l1-1-1-2Z"/> @break
        @case('fax') <rect x="3" y="8" width="18" height="10" rx="2"/><path d="M7 8V3h10v5M7 15h10v6H7zM17 11h1"/> @break
        @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/> @break
        @case('pin') <path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/> @break
        @case('shield') <path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z"/><path d="m8 12 3 3 5-6"/> @break
        @case('chat') <path d="M21 11a8 8 0 0 1-8 8H7l-5 3 2-6a8 8 0 1 1 17-5Z"/><path d="M8 10h8M8 14h5"/> @break
        @case('box') <path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v9l9 5 9-5V8M12 13v9M7 5.8l9 5"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.8"/><path d="m16 16 5 5"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('expand') <path d="M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6"/> @break
        @case('chevron') <path d="m9 5 7 7-7 7"/> @break
        @case('reset') <path d="M4 10a8 8 0 1 1 2 8M4 4v6h6"/> @break
        @case('tag') <path d="M3 4h8l10 10-7 7L3 10Z"/><circle cx="7.5" cy="7.5" r="1"/> @break
        @case('copy') <rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 4H6a2 2 0 0 0-2 2v10"/> @break
        @case('specifications') <rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 10h16m-16 5h16m-10-5v10"/> @break
        @case('linkedin') <rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v6m0-8h.01M12 16v-6m0 2a2 2 0 0 1 4 0v4"/> @break
        @case('layers') <path d="m12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5"/> @break
        @case('facebook') <path d="M14 21v-8h3l.5-4H14V7a1.5 1.5 0 0 1 1.5-1.5H18V2h-3a5 5 0 0 0-5 5v2H7v4h3v8Z"/> @break
        @case('instagram') <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/> @break
        @case('youtube') <rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3Z"/> @break
        @case('x') <path d="M4 3h4l12 18h-4L4 3Zm16 0-7 8m-2 2-7 8"/> @break
        @case('info') <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/> @break
        @case('share') <circle cx="5" cy="12" r="2.5"/><circle cx="19" cy="5" r="2.5"/><circle cx="19" cy="19" r="2.5"/><path d="m7.3 10.8 9.4-4.7m-9.4 7.1 9.4 4.7"/> @break
        @default <path d="M4 12h16m-6-6 6 6-6 6"/>
    @endswitch
</svg>
