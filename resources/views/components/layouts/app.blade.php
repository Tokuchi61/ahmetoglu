@props(['general', 'branding', 'seo', 'metadata', 'schema', 'navigationPages', 'footerPages', 'catalogGroups', 'contact', 'phone', 'email', 'socialLinks', 'preloadImage' => null, 'preloadSrcset' => null, 'preloadSizes' => null, 'errorTitle' => null])
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @if($preloadImage)
        <link rel="preload" as="image" href="{{ $preloadImage }}" fetchpriority="high"@if($preloadSrcset) imagesrcset="{{ $preloadSrcset }}" imagesizes="{{ $preloadSizes }}"@endif>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if($errorTitle)
        <title>{{ $errorTitle }} | {{ $general->site_name }}</title>
        <meta name="robots" content="noindex, nofollow" />
    @else
        @include('components.seo.meta')
        @include('components.seo.schema')
    @endif
    @if($branding->favicon)
        <link rel="icon" href="{{ $branding->imageUrl('favicon') }}" />
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48" />
    @endif
    @if($seo?->google_verification_code)
        <meta name="google-site-verification" content="{{ $seo->google_verification_code }}" />
    @endif
    @if($seo?->bing_verification_code)
        <meta name="msvalidate.01" content="{{ $seo->bing_verification_code }}" />
    @endif
</head>
<body class="bg-mist font-sans text-ink antialiased">
    <a href="#ana-icerik" class="fixed top-3 left-3 z-100 -translate-y-24 rounded-md bg-white px-5 py-3 font-semibold text-electric shadow-lg focus:translate-y-0">Ana içeriğe geç</a>
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    {{ $slot }}
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" :catalog-groups="$catalogGroups" />
    <button type="button" data-back-to-top hidden aria-label="Başa dön" class="fixed right-4 bottom-[max(1rem,env(safe-area-inset-bottom))] z-30 size-11 place-items-center rounded-full bg-ink text-white shadow-lg ring-1 ring-white/30 hover:bg-electric sm:right-6 [&:not([hidden])]:grid">
        <x-ui.icon name="chevron" class="size-5 -rotate-90" />
    </button>
</body>
</html>
