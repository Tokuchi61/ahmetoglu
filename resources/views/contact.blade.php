<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :navigation-pages="$navigationPages" />
    <main id="ana-icerik">
        <div class="site-container pt-7 pb-8 lg:pt-9">
            <nav aria-label="İçerik yolu" class="mb-5 flex items-center gap-2 text-sm text-slate-600">
                <a class="py-2 hover:text-electric" href="{{ route('home') }}">Ana Sayfa</a>
                <x-site.icon name="chevron" class="size-3" />
                <span aria-current="page">İletişim</span>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-5">
                <h1 class="section-title">{{ isset($quoteProduct) ? 'Teklif alın' : 'İletişim' }}</h1>
                @if($socialLinks)
                    <nav class="flex flex-wrap gap-x-5 text-sm font-semibold text-electric" aria-label="Sosyal medya">
                        @foreach($socialLinks as $link)
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-1 hover:underline">{{ $link['label'] }}<span class="sr-only"> (yeni sekmede açılır)</span><x-site.icon class="size-4 -rotate-45" /></a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
        <div class="site-container grid items-start gap-8 pb-14 lg:grid-cols-[1.25fr_1fr] lg:gap-12">
            <section aria-labelledby="form-title" class="min-w-0 rounded-xl border border-slate-200 p-5 shadow-sm sm:p-8">
                <h2 id="form-title" class="text-2xl font-semibold">{{ isset($quoteProduct) ? 'Teklif talebiniz' : 'Bize yazın' }}</h2>
                @isset($quoteProduct)
                    <div class="mt-5 flex items-center gap-4 rounded-lg bg-mist p-4">
                        @if($photo = $quoteProduct->coverUrl('thumb'))
                            <img src="{{ $photo }}" width="72" height="72" alt="" class="size-16 rounded-md bg-white object-contain">
                        @endif
                        <div class="min-w-0 wrap-anywhere">
                            <a class="font-semibold hover:text-electric" href="{{ route('catalog.show', $quoteProduct->slug) }}">{{ $quoteProduct->name }}</a>
                            @if(filled($quoteProduct->product_code))<p class="mt-1 text-sm text-slate-600">{{ $quoteProduct->product_code }}</p>@endif
                        </div>
                        <a class="ml-auto grid size-11 shrink-0 place-items-center rounded-full hover:bg-white" aria-label="Ürün seçimini kaldır" href="{{ route('contact.show') }}"><x-site.icon name="close" /></a>
                    </div>
                @endisset
                <p class="mt-3 text-sm leading-6 text-slate-600">Yıldız (*) ile işaretli alanlar zorunludur.</p>
                @if(session('contact_success'))<div role="status" tabindex="-1" data-form-feedback class="mt-6 rounded-md border border-green-300 bg-green-50 p-4 text-sm leading-7 text-green-900">{{ session('contact_success') }}</div>@endif
                @if(isset($formError))<div role="alert" tabindex="-1" data-form-feedback class="mt-6 rounded-md border border-red-300 bg-red-50 p-4 text-sm leading-7 text-red-900">{{ $formError }}</div>@endif
                @if($errors->any())
                    <div role="alert" tabindex="-1" data-form-feedback aria-labelledby="form-errors-title" class="mt-6 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                        <h3 id="form-errors-title" class="font-semibold">Lütfen aşağıdaki alanları kontrol edin.</h3><ul class="mt-2 list-inside list-disc space-y-2">@foreach($errors->messages() as $field => $messages)<li><a class="underline underline-offset-2" href="#{{ in_array($field, ['full_name', 'email', 'phone', 'subject', 'message']) ? $field : 'contact-form' }}">{{ $messages[0] }}</a></li>@endforeach</ul>
                    </div>
                @endif
                @if(!$email)<p class="mt-6 rounded-md bg-mist p-4 text-sm leading-7 text-slate-600">Form geçici olarak kullanılamıyor. Lütfen mevcut diğer iletişim kanallarımızı kullanın.</p>@endif
                <form id="contact-form" method="POST" action="{{ route('contact.store') }}" class="mt-7 grid gap-5" data-contact-form novalidate>
                    @csrf
                    @isset($quoteProduct)
                        <input type="hidden" name="product_id" value="{{ $quoteProduct->id }}">
                    @endisset
                    <input type="hidden" name="form_token" value="{{ $formToken }}" />
                    <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true"><label for="website">Bu alanı boş bırakın</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off" /></div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-site.form-field name="full_name" label="Ad soyad" :value="$formInput['full_name'] ?? ''" :required="true" maxlength="100" autocomplete="name" />
                        <x-site.form-field name="email" label="E-posta" type="email" :value="$formInput['email'] ?? ''" :required="true" maxlength="254" autocomplete="email" />
                    </div>
                    <x-site.form-field name="phone" label="Telefon" type="tel" :value="$formInput['phone'] ?? ''" maxlength="30" autocomplete="tel" />
                    <x-site.form-field name="subject" label="Konu" :value="$formInput['subject'] ?? (isset($quoteProduct) ? 'Teklif talebi' : '')" :required="true" maxlength="150" autocomplete="off" />
                    <x-site.form-field name="message" label="Mesajınız" :value="$formInput['message'] ?? ''" :required="true" :multiline="true" maxlength="5000" />
                    <p class="text-xs leading-6 text-slate-500">Bilgileriniz yalnızca mesajınızı yanıtlamak için kullanılır. Lütfen mesajınıza hassas kişisel bilgi eklemeyin.</p>
                    <button type="submit" @disabled(!$email) class="inline-flex min-h-12 cursor-pointer items-center justify-center gap-3 rounded-md bg-electric px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60"><span data-submit-label>{{ isset($quoteProduct) ? 'Teklif talebini gönder' : 'Mesajı gönder' }}</span><x-site.icon class="size-4" /></button>
                </form>
            </section>
            <section aria-labelledby="contact-info-title" class="min-w-0 rounded-xl bg-mist p-5 sm:p-8">
                <h2 id="contact-info-title" class="text-2xl font-semibold">Bize ulaşın</h2>
                <dl class="mt-6 grid gap-5 border-t border-slate-200 pt-7 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @if($phone)<div><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="phone" class="size-4 text-electric" />Telefon</dt><dd><a href="{{ $phone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->phone }}</a></dd></div>@endif
                    @if($alternativePhone)<div><dt class="mb-2 text-sm text-slate-500">Alternatif telefon</dt><dd><a href="{{ $alternativePhone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->alternative_phone }}</a></dd></div>@endif
                    @if($email)<div class="min-w-0"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="mail" class="size-4 text-electric" />E-posta</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-10 items-center text-sm font-semibold break-all hover:text-electric">{{ $email }}</a></dd></div>@endif
                    @if($whatsappUrl)<div><dt class="mb-2 text-sm text-slate-500">WhatsApp</dt><dd><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold hover:text-electric">{{ $contact->whatsapp }}<span class="sr-only"> (yeni sekmede açılır)</span><x-site.icon class="size-4" /></a></dd></div>@endif
                    @if($contact->fax)<div><dt class="mb-2 text-sm text-slate-500">Faks</dt><dd class="text-sm leading-7">{{ $contact->fax }}</dd></div>@endif
                    @if($contact->address)<div class="sm:col-span-2 lg:col-span-1 xl:col-span-2"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="pin" class="size-4 text-electric" />Adres</dt><dd class="text-sm leading-7 whitespace-pre-line">{{ $contact->address }}</dd>
                        <dd><a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($contact->address) }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline" target="_blank" rel="noopener noreferrer">Haritada görüntüle <span class="sr-only">(yeni sekmede açılır)</span><x-site.icon class="size-4 -rotate-45" /></a></dd></div>@endif
                </dl>
                @if(!$phone && !$email && !$contact->address)<p class="mt-4 text-sm leading-7 text-slate-600">İletişim bilgilerimiz yakında burada yer alacak.</p>@endif
                <section aria-labelledby="hours-title" class="mt-6 border-t border-slate-200 pt-6">
                    <h3 id="hours-title" class="flex items-center gap-2 text-base font-semibold"><x-site.icon name="clock" class="size-5 text-electric" />Çalışma saatleri</h3>
                    <dl class="mt-5 grid gap-3 text-sm">
                        @foreach(\App\Settings\ContactSettings::weekdays() as $day => $label)
                            @php($hours = $contact->working_hours[$day] ?? ['is_closed' => true, 'opening_time' => null, 'closing_time' => null])
                            <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $hours['is_closed'] ? 'Kapalı' : (($hours['opening_time'] ?: '—').' – '.($hours['closing_time'] ?: '—')) }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            </section>
        </div>
        @if($mapEmbed)<section aria-label="Konumumuz" class="site-container pb-16"><h2 class="mb-5 text-2xl font-semibold">Bizi ziyaret edin</h2><div class="overflow-hidden rounded-lg border border-slate-200 [&_iframe]:h-96 [&_iframe]:w-full">{!! $mapEmbed !!}</div></section>@endif
    </main>
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$footerPages" />
</x-site.layout>
