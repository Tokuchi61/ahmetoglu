    <title>{{ $metadata->title }}</title>
    <meta name="description" content="{{ $metadata->description }}" />
    <meta name="robots" content="{{ $metadata->robots }}" />
    <meta name="theme-color" content="#142b45" />
    <link rel="canonical" href="{{ $metadata->url }}" />
    @include('components.seo.open-graph')
    @include('components.seo.twitter')
