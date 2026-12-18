<article class="result pad">
    <div style="display:flex;align-items:center;gap:10px">
        @if($favicon)
            <img width="26" height="26" src="{{ $favicon }}" alt="">
        @else
            <span style="border-radius:50%;padding:5px 10px;background:#eef3f8">{{ mb_substr($seo->site,0,1) }}</span>
        @endif
        <div>{{ $seo->site }}<small>{{ $seo->url }}</small></div>
    </div>
    @if($seo->imageSource!=='Sistem görseli')
        <img src="{{ $seo->image }}" alt="{{ $seo->alt }}" style="float:right;margin:8px 0 0 8px;width:72px;height:72px;border-radius:10px;object-fit:cover">
    @endif
    <h4>{{ $seo->title }}</h4>
    <p class="clip" style="-webkit-line-clamp:{{ $id==='google-mobile'?3:2 }}">{{ $seo->description }}</p>
</article>
