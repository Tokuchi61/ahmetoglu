<section id="referanslar" aria-labelledby="references-title" class="section-space bg-blue-50/60">
    <div class="site-container grid gap-10 lg:grid-cols-[1fr_1.2fr] lg:items-center lg:gap-20">
        <div><p class="mb-3 text-sm font-semibold text-electric">Referanslar</p><h2 id="references-title" class="section-title">Farklı alanlar.<br />Ortak ihtiyaç: enerji.</h2><p class="mt-5 max-w-md text-sm leading-7 text-slate-600">Elektrik malzemelerinin hayat bulduğu uygulama alanlarına bir bakış. Projenizin ihtiyaçlarını birlikte konuşalım.</p></div>
        <div>
            <div class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200">
                @foreach(['Konut projeleri' => 'Yaşam alanları', 'Ticari alanlar' => 'Mağaza ve ofisler', 'Endüstriyel yapılar' => 'Üretim alanları', 'Ortak kullanım alanları' => 'Sosyal alanlar'] as $area => $detail)
                    <div class="flex min-h-34 flex-col justify-center gap-2 bg-white p-5 sm:p-7"><h3 class="text-base font-semibold">{{ $area }}</h3><p class="text-xs text-slate-500">{{ $detail }}</p></div>
                @endforeach
            </div>
            <p class="mt-4 text-xs leading-5 text-slate-500">Örnek uygulama alanlarıdır. Tamamlanmış müşteri veya proje referansı olarak sunulmamaktadır.</p>
        </div>
    </div>
</section>
