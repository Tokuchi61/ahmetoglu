<article style="position:relative">
    <img class="banner" src="{{ $seo->image }}" alt="{{ $seo->alt }}">
    <div style="position:absolute;bottom:10px;left:10px;right:10px;color:white;background:#000b;padding:5px 10px;border-radius:6px"><h4>{{ $seo->socialTitle }}</h4></div>
</article><small>{{ parse_url($seo->url,PHP_URL_HOST) }}</small>
