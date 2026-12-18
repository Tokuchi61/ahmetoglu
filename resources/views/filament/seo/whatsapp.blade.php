<article class="pad" style="background:#dcf8c6">
    <div style="background:#cbeec3;border-radius:8px;overflow:hidden"><img class="banner" src="{{ $seo->image }}" alt="{{ $seo->alt }}"><div class="pad"><h4>{{ $seo->socialTitle }}</h4><p class="clip">{{ $seo->socialDescription }}</p><small>{{ parse_url($seo->url,PHP_URL_HOST) }}</small></div></div>
    <span style="color:#006a86">{{ $seo->url }}</span>
</article>
