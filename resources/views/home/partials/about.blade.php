<section id="kurumsal" aria-labelledby="about-title" class="border-y border-slate-200 bg-mist py-12 md:py-18">
    <div class="site-container grid items-center gap-8 lg:grid-cols-2 lg:gap-16">
        <div>
            @php($aboutImage = app(\App\Services\ResponsiveImageService::class)->make(public_path('images/home/electrical-panel.webp'), asset('images/home/electrical-panel.webp'), [768, 1280, 1600, 1920]))
            <img src="{{ $aboutImage['src'] }}" @if($aboutImage['srcset']) srcset="{{ $aboutImage['srcset'] }}" sizes="(min-width: 1024px) 50vw, 100vw" @endif alt="Şalt ve dağıtım ekipmanlarının detay görünümü, temsili görsel" width="{{ $aboutImage['width'] ?: 800 }}" height="{{ $aboutImage['height'] ?: 720 }}" loading="lazy" class="aspect-[4/3] w-full rounded-xl object-cover object-right" />
        </div>
        <div>
            <h2 id="about-title" class="section-title">Ahmetoğlu'nu tanıyın</h2>
            <p class="mt-6 text-base leading-8 text-slate-600">{{ $general->company_description ?: 'Elektrik, bir yapının görünmeyen ama hayatı mümkün kılan gücüdür. Ahmetoğlu olarak kablo, şalt, aydınlatma ve tesisat malzemelerini tek bir çatı altında buluşturmayı hedefliyoruz.' }}</p>
            <p class="mt-4 text-sm leading-7 text-slate-600">İster yaşam alanınız ister iş yeriniz için olsun; ihtiyacınızı dinleyerek, kullanım amacınıza uygun ürünleri birlikte değerlendirelim.</p>
            <div class="mt-7 grid grid-cols-1 gap-4 border-y border-slate-200 py-6 sm:grid-cols-2">
                <span class="flex items-center gap-3 text-sm font-medium"><x-ui.icon name="check" class="size-5 text-electric" />İhtiyaca odaklanan yaklaşım</span>
                <span class="flex items-center gap-3 text-sm font-medium"><x-ui.icon name="check" class="size-5 text-electric" />Açık ve kolay iletişim</span>
            </div>
        </div>
    </div>
</section>
