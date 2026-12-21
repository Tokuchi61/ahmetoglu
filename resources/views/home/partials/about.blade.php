<section id="kurumsal" aria-labelledby="about-title" class="section-space border-y border-slate-200 bg-blue-50/60">
    <div class="site-container grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
        <div class="relative pb-6 pr-6">
            <div class="absolute inset-x-6 inset-y-6 rounded-lg bg-white" aria-hidden="true"></div>
            @php($aboutImage = app(\App\Services\ResponsiveImageService::class)->make(public_path('images/home/electrical-panel.webp'), asset('images/home/electrical-panel.webp'), [768, 1280, 1600, 1920]))
            <img src="{{ $aboutImage['src'] }}" @if($aboutImage['srcset']) srcset="{{ $aboutImage['srcset'] }}" sizes="(min-width: 1024px) 50vw, 100vw" @endif alt="Şalt ve dağıtım ekipmanlarının detay görünümü, temsili görsel" width="{{ $aboutImage['width'] ?: 800 }}" height="{{ $aboutImage['height'] ?: 720 }}" loading="lazy" class="relative aspect-[10/9] w-full rounded-lg object-cover object-right" />
            <div class="absolute right-0 bottom-0 flex max-w-65 items-center gap-4 rounded-md bg-electric p-5 text-white shadow-lg"><x-ui.icon name="bolt" class="size-9 shrink-0" /><p class="text-sm font-medium leading-6">Her bağlantıda<br />birlikte daha ileriye.</p></div>
        </div>
        <div>
            <p class="mb-4 text-sm font-semibold text-electric">Ahmetoğlu'nu tanıyın</p>
            <h2 id="about-title" class="section-title">Sadece malzeme değil,<br class="hidden sm:block" /> çözüm odaklı bir yaklaşım.</h2>
            <p class="mt-6 text-base leading-8 text-slate-600">{{ $general->company_description ?: 'Elektrik, bir yapının görünmeyen ama hayatı mümkün kılan gücüdür. Ahmetoğlu olarak kablo, şalt, aydınlatma ve tesisat malzemelerini tek bir çatı altında buluşturmayı hedefliyoruz.' }}</p>
            <p class="mt-4 text-sm leading-7 text-slate-600">İster yaşam alanınız ister iş yeriniz için olsun; ihtiyacınızı dinleyerek, kullanım amacınıza uygun ürünleri birlikte değerlendirelim.</p>
            <div class="mt-7 grid grid-cols-1 gap-4 border-y border-slate-200 py-6 sm:grid-cols-2">
                <span class="flex items-center gap-3 text-sm font-medium"><x-ui.icon name="check" class="size-5 text-electric" />İhtiyaca odaklanan yaklaşım</span>
                <span class="flex items-center gap-3 text-sm font-medium"><x-ui.icon name="check" class="size-5 text-electric" />Açık ve kolay iletişim</span>
            </div>
        </div>
    </div>
</section>
