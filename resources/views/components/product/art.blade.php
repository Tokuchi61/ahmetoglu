@props(['type' => 'breaker', 'uid' => 'product'])
<svg {{ $attributes->class('product-art') }} viewBox="0 0 300 240" fill="none" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $uid }}-body" x1="70" y1="40" x2="240" y2="220" gradientUnits="userSpaceOnUse"><stop stop-color="#fff"/><stop offset=".5" stop-color="#e8edf2"/><stop offset="1" stop-color="#b6c2cf"/></linearGradient>
        <linearGradient id="{{ $uid }}-metal"><stop stop-color="#a7b8c8"/><stop offset=".5" stop-color="#f2f5f8"/><stop offset="1" stop-color="#7a8da2"/></linearGradient>
    </defs>
    @switch($type)
        @case('cable')
            <g transform="rotate(-15 150 120)">
                @foreach(range(0, 5) as $coil)
                    <ellipse cx="{{ 140 + $coil * 3 }}" cy="{{ 108 + $coil * 7 }}" rx="77" ry="49" stroke="#142b45" stroke-width="15"/>
                    <ellipse cx="{{ 140 + $coil * 3 }}" cy="{{ 105 + $coil * 7 }}" rx="77" ry="49" stroke="#304b67" stroke-width="4"/>
                @endforeach
                <path d="M205 153c21 0 27 14 39 14h22" stroke="#142b45" stroke-width="13"/><path d="M257 167h20" stroke="#c48a4c" stroke-width="8"/>
                <path d="M76 75h130l-4 29H74l2-29Z" fill="#165dde"/><path d="M100 86h60m-60 8h42" stroke="white" stroke-width="3" opacity=".8"/>
            </g>
            @break
        @case('lighting')
            <path d="m66 96 90-57 87 58-89 63-88-64Z" fill="url(#{{ $uid }}-metal)" stroke="#9bacbd" stroke-width="2"/>
            <path d="m66 96 88 64 89-63v17l-89 64-88-65V96Z" fill="#acbac8"/>
            <path d="m78 96 78-47 74 48-76 52-76-53Z" fill="white"/>
            <path d="M154 178v15c0 15 45 2 45 16s-40 4-40 17" stroke="#142b45" stroke-width="4"/>
            <path d="m103 97 52-32 50 32-51 35-51-35Z" fill="#f9fbff"/>
            @break
        @case('socket')
            <path d="m84 49 137 12 13 136-137-8-13-140Z" fill="#b4c1ce"/>
            <rect x="69" y="41" width="145" height="145" rx="12" fill="url(#{{ $uid }}-body)" stroke="#b9c6d3"/>
            <rect x="87" y="59" width="109" height="109" rx="8" fill="#fff" stroke="#dce4eb"/>
            <circle cx="142" cy="113" r="39" fill="#d4dde6"/><circle cx="142" cy="111" r="34" fill="#f1f4f7"/>
            <circle cx="128" cy="111" r="5" fill="#142b45"/><circle cx="156" cy="111" r="5" fill="#142b45"/>
            <path d="M142 77v12m0 44v12" stroke="#8d9eaf" stroke-width="6"/>
            @break
        @case('panel')
            <path d="m83 34 146 16v155l-146-7V34Z" fill="#aab9c9"/>
            <rect x="65" y="29" width="146" height="168" rx="7" fill="url(#{{ $uid }}-body)" stroke="#b7c4d2"/>
            <rect x="80" y="52" width="116" height="102" rx="5" fill="#233e59"/>
            @foreach(range(0, 4) as $i)
                <rect x="{{ 89 + $i * 20 }}" y="70" width="17" height="66" rx="2" fill="#edf2f6"/>
                <rect x="{{ 92 + $i * 20 }}" y="94" width="11" height="17" rx="1" fill="#165dde"/>
            @endforeach
            <path d="M85 171h51" stroke="#b6c4d0" stroke-width="4"/>
            @break
        @case('accessory')
            @foreach(range(0, 4) as $i)
                <path d="M{{ 77 + $i * 22 }} 58v101q0 23 25 23h99" stroke="#aab8c7" stroke-width="17"/>
                <path d="M{{ 74 + $i * 22 }} 58v98q0 23 25 23h99" stroke="url(#{{ $uid }}-metal)" stroke-width="11"/>
            @endforeach
            @break
        @default
            <path d="m97 35 107 13 13 148-107-7L97 35Z" fill="#a6b5c4"/>
            @foreach(range(0, 2) as $i)
                <g transform="translate({{ $i * 31 }} 0)">
                    <path d="M81 39h31v19h7v124h-7v18H81v-18h-7V58h7V39Z" fill="url(#{{ $uid }}-body)" stroke="#b8c6d4"/>
                    <rect x="83" y="67" width="27" height="42" rx="2" fill="#bdc9d5"/>
                    <path d="M86 77h21v28H86z" fill="#165dde"/>
                    <path d="M87 78h19" stroke="#84acff" stroke-width="3"/>
                    <path d="M85 127h22m-22 7h15m-15 6h19" stroke="#8b9daf" stroke-width="2"/>
                    <circle cx="96" cy="49" r="4" fill="#8c9cab"/><path d="M93 49h6" stroke="#e8eef4"/>
                    <circle cx="96" cy="188" r="4" fill="#8c9cab"/>
                </g>
            @endforeach
    @endswitch
</svg>
