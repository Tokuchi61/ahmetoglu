@props(['general', 'branding', 'seo', 'title', 'description', 'navigationPages', 'footerPages', 'contact', 'phone', 'email', 'socialLinks'])
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}" />
    <meta name="robots" content="{{ $seo->indexing_enabled ? 'index, follow' : 'noindex, nofollow' }}" />
    <meta name="theme-color" content="#142b45" />
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta property="og:type" content="website" />
    <meta property="og:locale" content="tr_TR" />
    <meta property="og:site_name" content="{{ $general->site_name }}" />
    <meta property="og:title" content="{{ $title }}" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $title }}" />
    <meta name="twitter:description" content="{{ $description }}" />
    <meta property="og:image" content="{{ url($branding->imageUrl('default_social_image') ?: asset('images/home/electrical-panel.webp')) }}" />
    <meta name="twitter:image" content="{{ url($branding->imageUrl('default_social_image') ?: asset('images/home/electrical-panel.webp')) }}" />
    @if($branding->favicon)
        <link rel="icon" href="{{ $branding->imageUrl('favicon') }}" />
    @endif
    @if($seo->google_verification_code)
        <meta name="google-site-verification" content="{{ $seo->google_verification_code }}" />
    @endif
    @if($seo->bing_verification_code)
        <meta name="msvalidate.01" content="{{ $seo->bing_verification_code }}" />
    @endif
    @if(request()->routeIs('home'))<link rel="preload" as="image" href="{{ asset('images/home/electrical-panel.webp') }}" fetchpriority="high" />@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <a href="#ana-icerik" class="fixed top-3 left-3 z-100 -translate-y-24 rounded-md bg-white px-5 py-3 font-semibold text-electric shadow-lg focus:translate-y-0">Ana içeriğe geç</a>
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    {{ $slot }}
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" />
</body>
</html>
