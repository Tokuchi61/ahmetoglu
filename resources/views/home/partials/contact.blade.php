<section id="iletisim" aria-labelledby="contact-title" class="section-space">
    <div class="site-container">
        <div class="grid gap-12 lg:grid-cols-[1fr_1.1fr] lg:gap-20">
            <div><p class="mb-4 text-sm font-semibold text-electric">İletişim</p><h2 id="contact-title" class="section-title">Bir sonraki projenize<br class="hidden sm:block" /> birlikte enerji verelim.</h2><p class="mt-6 max-w-md text-base leading-8 text-slate-600">İhtiyacınız olan ürünü biliyor ya da seçenekleri değerlendirmek istiyor olabilirsiniz. İlk adımı birlikte atalım.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if($phone)<x-ui.button :href="$phone">Bizi arayın</x-ui.button>@endif
                    @if($whatsappUrl)<x-ui.button :href="$whatsappUrl" target="_blank" rel="noopener noreferrer">WhatsApp ile yazın<span class="sr-only"> (yeni sekmede açılır)</span></x-ui.button>@endif
                    @if($email && !$phone && !$whatsappUrl)<x-ui.button :href="'mailto:'.$email">E-posta gönderin</x-ui.button>@endif
                </div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-mist p-6 sm:p-9">
                <h3 class="text-xl font-semibold">Bize ulaşın</h3>
                <dl class="mt-6 grid gap-6 sm:grid-cols-2">
                    @if($phone)<div><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-ui.icon name="phone" class="size-4" />Telefon</dt><dd><a href="{{ $phone }}" class="inline-flex min-h-8 items-center font-semibold hover:text-electric">{{ $contact->phone }}</a></dd></div>@endif
                    @if($alternativePhone)<div><dt class="mb-2 text-xs text-slate-500">Alternatif telefon</dt><dd><a href="{{ $alternativePhone }}" class="inline-flex min-h-8 items-center font-semibold hover:text-electric">{{ $contact->alternative_phone }}</a></dd></div>@endif
                    @if($email)<div class="min-w-0"><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-ui.icon name="mail" class="size-4" />E-posta</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-8 items-center font-semibold break-all hover:text-electric">{{ $email }}</a></dd></div>@endif
                    @if($contact->fax)<div><dt class="mb-2 text-xs text-slate-500">Faks</dt><dd class="text-sm">{{ $contact->fax }}</dd></div>@endif
                    @if($contact->address)<div class="sm:col-span-2"><dt class="mb-2 flex items-center gap-2 text-xs text-slate-500"><x-ui.icon name="pin" class="size-4" />Adres</dt><dd class="text-sm leading-7 whitespace-pre-line">{{ $contact->address }}</dd></div>@endif
                </dl>
                @if(!$phone && !$alternativePhone && !$email && !$contact->address && !$whatsappUrl)<p class="mt-5 text-sm leading-7 text-slate-600">İletişim bilgilerimiz yakında burada yer alacak. Bizi ziyaret ettiğiniz için teşekkür ederiz.</p>@endif
                <details class="mt-6 border-t border-slate-200 pt-4">
                    <summary class="flex min-h-11 items-center justify-between gap-3 text-sm font-semibold"><span class="flex items-center gap-2"><x-ui.icon name="clock" class="size-4 text-electric" />Çalışma saatleri</span><span aria-hidden="true">+</span></summary>
                    <dl class="grid gap-3 pt-4 text-sm">
                        @foreach(\App\Settings\ContactSettings::weekdays() as $day => $label)
                            @php($hours = $contact->working_hours[$day] ?? ['is_closed' => true, 'opening_time' => null, 'closing_time' => null])
                            <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $hours['is_closed'] ? 'Kapalı' : (($hours['opening_time'] ?: '—').' – '.($hours['closing_time'] ?: '—')) }}</dd></div>
                        @endforeach
                    </dl>
                </details>
            </div>
        </div>
        @if($mapEmbed)<div class="mt-10 overflow-hidden rounded-lg border border-slate-200 [&_iframe]:h-80 [&_iframe]:w-full">{!! $mapEmbed !!}</div>@endif
    </div>
</section>
