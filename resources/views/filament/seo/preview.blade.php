@once
<style>
.seo-panel{display:grid;gap:1.25rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,315px),1fr));align-items:start;font-size:14px;line-height:1.5;overflow-wrap:anywhere}
.seo-panel nav{display:flex;flex-wrap:wrap;gap:5px;margin:10px 0}
.seo-panel button{font-size:12px;font-weight:600;border:1px solid #94a3b860;border-radius:20px;padding:6px 10px;cursor:pointer}
.seo-panel button[aria-pressed=true]{background:#144b70;color:white}
.seo-panel button:focus-visible{outline:2px solid currentColor;outline-offset:2px}
.seo-panel article{background:white;color:#263648;border:1px solid #dae1e9;border-radius:14px;overflow:hidden;font:14px/1.5 Arial,sans-serif}
.seo-panel small{display:block;font-size:12px;opacity:.82}
.seo-panel .pad{padding:16px}
.seo-panel .banner{display:block;width:100%;aspect-ratio:1.91;object-fit:cover}
.seo-panel h4{font-size:17px;font-weight:600;line-height:1.3;margin:4px 0}
.seo-panel .result h4{font-size:20px;color:#1a0dab;font-weight:400}
.seo-panel .clip,.seo-panel h4{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden}
.seo-panel progress{display:block;width:100%;height:8px;accent-color:#0d9488;margin:5px 0 10px}
.seo-panel li{margin:4px 0;list-style:disc inside}
</style>
@endonce
<div class="seo-panel" x-data="{ mode: 'google-desktop' }" wire:key="seo-preview-{{ $kind }}">
    <div style="min-width:0">
        <strong>Arama ve paylaşım önizlemesi</strong>
        <nav aria-label="Önizleme platformu">
            @foreach(['google-desktop'=>'Google · Masaüstü','google-mobile'=>'Google · Mobil','facebook'=>'Facebook','whatsapp'=>'WhatsApp','linkedin'=>'LinkedIn','twitter'=>'X'] as $id=>$label)
                <button type="button" x-on:click="mode='{{ $id }}'" x-bind:aria-pressed="mode==='{{ $id }}'">{{ $label }}</button>
            @endforeach
        </nav>
        @foreach(['google-desktop','google-mobile','facebook','whatsapp','linkedin','twitter'] as $id)
            <div x-cloak x-show="mode==='{{ $id }}'">
                @include('filament.seo.'.$id)
            </div>
        @endforeach
        <small style="margin-top:10px">Temsilî görünüm. Platformlar metni ve kırpmayı değiştirebilir.</small>
        <small>Başlık kaynağı · {{ $seo->titleSource }}</small>
        <small>Açıklama kaynağı · {{ $seo->descriptionSource }}</small>
        <small>Görsel kaynağı · {{ $seo->imageSource }}</small>
        <small>{{ $seo->robots }} · {{ $seo->url }}</small>
    </div>
    @include('filament.seo.analysis')
</div>
