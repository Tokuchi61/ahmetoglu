<section aria-labelledby="why-title" class="relative overflow-hidden bg-ink text-white">
    <div class="circuit-pattern absolute inset-0" aria-hidden="true"></div>
    <div class="site-container relative grid gap-12 py-16 lg:grid-cols-[.85fr_1.4fr] lg:gap-20 lg:py-20">
        <div><p class="mb-4 text-sm font-medium text-signal">Neden Ahmetoğlu?</p><h2 id="why-title" class="section-title">Doğru seçim,<br />güçlü bir başlangıç.</h2><p class="mt-6 max-w-sm text-sm leading-7 text-slate-300">Her projenin ihtiyacı farklıdır. Bizim için önemli olan, size uygun çözümü birlikte bulmaktır.</p></div>
        <div class="grid gap-x-9 gap-y-8 sm:grid-cols-2">
            @foreach([
                ['icon' => 'box', 'title' => 'Bir arada ürün grupları', 'text' => 'Kablo, şalt, aydınlatma ve tesisat ihtiyaçlarını birlikte değerlendirin.'],
                ['icon' => 'chat', 'title' => 'İhtiyacınızı dinliyoruz', 'text' => 'Kullanım alanınızı ve beklentilerinizi konuşarak başlayalım.'],
                ['icon' => 'shield', 'title' => 'Bilinçli ürün seçimi', 'text' => 'Seçiminizi teknik gereksinimler ve uygulama koşullarıyla birlikte ele alın.'],
                ['icon' => 'bolt', 'title' => 'Çözüme odaklanıyoruz', 'text' => 'Tek bir üründen proje ihtiyaçlarına kadar birlikte yol alalım.'],
            ] as $reason)
                <div class="border-t border-white/20 pt-5"><x-ui.icon :name="$reason['icon']" class="mb-4 size-7 text-signal" /><h3 class="text-base font-semibold">{{ $reason['title'] }}</h3><p class="mt-2 text-sm leading-7 text-slate-300">{{ $reason['text'] }}</p></div>
            @endforeach
        </div>
    </div>
</section>
