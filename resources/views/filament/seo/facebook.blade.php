<article style="background:#f0f2f5">
    <img class="banner" src="{{ $seo->image }}" alt="{{ $seo->alt }}">
    <div class="pad"><small>{{ parse_url($seo->url,PHP_URL_HOST) }}</small><h4>{{ $seo->socialTitle }}</h4><p class="clip">{{ $seo->socialDescription }}</p></div>
</article>
