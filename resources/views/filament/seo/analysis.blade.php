<div aria-live="polite">
    <strong>SEO puanı · {{ $analysis['score'] }}/100 · {{ $analysis['label'] }}</strong>
    <progress aria-label="SEO puanı" value="{{ $analysis['score'] }}" max="100"></progress>
    @foreach(['Başlık'=>[$seo->title,60],'Açıklama'=>[$seo->description,160]] as $label=>[$text,$limit])
        {{ $label }} · {{ mb_strlen($text) }}/{{ $limit }} karakter
        <progress aria-label="{{ $label }} uzunluğu" style="accent-color:{{ mb_strlen($text)>$limit?'#d97706':'#0d9488' }}" value="{{ mb_strlen($text) }}" max="{{ $limit }}"></progress>
    @endforeach
    <small>Öneriler kaydetmeyi engellemez. Puan, arama sıralamasını göstermez.</small>
    <ul>@foreach($analysis['warnings'] as $message)
        <li>{{ $message }}</li>
    @endforeach</ul>
</div>
