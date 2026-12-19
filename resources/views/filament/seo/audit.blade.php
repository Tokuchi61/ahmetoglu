@if($pending ?? false)
    <p role="status" class="text-sm">SEO denetimi hazırlanıyor. Biraz sonra bu pencereyi yeniden açın. İşlem arka planda hazırlanır.</p>
@else
<div style="overflow-wrap:anywhere">
    <p><strong>{{ $total }} yayımlanmış adres</strong> · {{ $eligible }} adres site haritasına uygun</p>
    <p>Kaydedilmiş içerikler ve tarama ayarları incelendi. Bilinçli kısıtlar da listelenir. Dış adreslere istek gönderilmez.</p>
    @forelse($issues as $reason => $count)
        <details style="padding:12px 0;border-bottom:1px solid #94a3b855">
            <summary style="cursor:pointer"><strong>{{ $count }}</strong> · {{ $reason }}</summary>
            @foreach($examples[$reason] as $example)
                <p style="margin-top:6px">{{ $example }}</p>
            @endforeach
            @if($count > 5)
                <small>İlk beş örnek gösteriliyor.</small>
            @endif
        </details>
    @empty
        <p>Denetlenen alanlarda sorun bulunmadı.</p>
    @endforelse
</div>

@endif
