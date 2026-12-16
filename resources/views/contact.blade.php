<x-site.layout :general="$general" :branding="$branding" :seo="$seo" :title="$title" :description="$description">
    <x-site.header :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :navigation-pages="$navigationPages" />
    <main id="ana-icerik">
        <x-site.page-heading title="İletişim" description="Bir ürün, bir proje ya da aklınızdaki bir soru. İlk bağlantıyı birlikte kuralım." />
        <div class="site-container grid gap-12 py-12 lg:grid-cols-[.85fr_1.15fr] lg:gap-16 lg:py-16">
            <section aria-labelledby="contact-info-title" class="min-w-0">
                <p class="mb-3 text-sm font-semibold text-electric">Birlikte çözüm bulalım</p>
                <h2 id="contact-info-title" class="text-3xl leading-tight font-semibold tracking-tight">Size bir mesaj kadar yakınız.</h2>
                <p class="mt-5 text-sm leading-7 text-slate-600">Elektrik malzemeleri ve proje ihtiyaçlarınız hakkında bize yazın ya da aşağıdaki kanallardan ulaşın.</p>
                <dl class="mt-8 grid gap-6 border-t border-slate-200 pt-7 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @if($phone)<div><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="phone" class="size-4 text-electric" />Telefon</dt><dd><a href="{{ $phone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->phone }}</a></dd></div>@endif
                    @if($alternativePhone)<div><dt class="mb-2 text-sm text-slate-500">Alternatif telefon</dt><dd><a href="{{ $alternativePhone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->alternative_phone }}</a></dd></div>@endif
                    @if($email)<div class="min-w-0"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="mail" class="size-4 text-electric" />E-posta</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-10 items-center text-sm font-semibold break-all hover:text-electric">{{ $email }}</a></dd></div>@endif
                    @if($whatsappUrl)<div><dt class="mb-2 text-sm text-slate-500">WhatsApp</dt><dd><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold hover:text-electric">{{ $contact->whatsapp }}<span class="sr-only"> (yeni sekmede açılır)</span><x-site.icon class="size-4" /></a></dd></div>@endif
                    @if($contact->fax)<div><dt class="mb-2 text-sm text-slate-500">Faks</dt><dd class="text-sm leading-7">{{ $contact->fax }}</dd></div>@endif
                    @if($contact->address)<div class="sm:col-span-2 lg:col-span-1 xl:col-span-2"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-site.icon name="pin" class="size-4 text-electric" />Adres</dt><dd class="text-sm leading-7 whitespace-pre-line">{{ $contact->address }}</dd></div>@endif
                </dl>
                @if(!$phone && !$email && !$contact->address)<p class="mt-4 text-sm leading-7 text-slate-600">İletişim bilgilerimiz yakında burada yer alacak.</p>@endif
                <section aria-labelledby="hours-title" class="mt-8 rounded-lg border border-slate-200 bg-mist p-6">
                    <h3 id="hours-title" class="flex items-center gap-2 text-base font-semibold"><x-site.icon name="clock" class="size-5 text-electric" />Çalışma saatleri</h3>
                    <dl class="mt-5 grid gap-3 text-sm">
                        @foreach(\App\Settings\ContactSettings::weekdays() as $day => $label)
                            @php($hours = $contact->working_hours[$day] ?? ['is_closed' => true, 'opening_time' => null, 'closing_time' => null])
                            <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $hours['is_closed'] ? 'Kapalı' : (($hours['opening_time'] ?: '—').' – '.($hours['closing_time'] ?: '—')) }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            </section>
            <section aria-labelledby="form-title" class="min-w-0 rounded-lg border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <h2 id="form-title" class="text-2xl font-semibold">Bize yazın</h2><p class="mt-3 text-sm leading-7 text-slate-600">Yıldız (*) ile işaretli alanlar zorunludur. Telefon numaranızı paylaşmak isteğe bağlıdır.</p>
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
                    <input type="hidden" name="form_token" value="{{ $formToken }}" />
                    <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true"><label for="website">Bu alanı boş bırakın</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off" /></div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-site.form-field name="full_name" label="Ad soyad" :value="$formInput['full_name'] ?? ''" :required="true" maxlength="100" autocomplete="name" />
                        <x-site.form-field name="email" label="E-posta" type="email" :value="$formInput['email'] ?? ''" :required="true" maxlength="254" autocomplete="email" />
                    </div>
                    <x-site.form-field name="phone" label="Telefon" type="tel" :value="$formInput['phone'] ?? ''" maxlength="30" autocomplete="tel" />
                    <x-site.form-field name="subject" label="Konu" :value="$formInput['subject'] ?? ''" :required="true" maxlength="150" autocomplete="off" />
                    <x-site.form-field name="message" label="Mesajınız" :value="$formInput['message'] ?? ''" :required="true" :multiline="true" maxlength="5000" />
                    <p class="text-xs leading-6 text-slate-500">Bilgileriniz yalnızca mesajınızı yanıtlamak için kullanılır. Lütfen mesajınıza hassas kişisel bilgi eklemeyin.</p>
                    <button type="submit" @disabled(!$email) class="inline-flex min-h-12 items-center justify-center gap-3 rounded-md bg-electric px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60"><span data-submit-label>Mesajı gönder</span><x-site.icon class="size-4" /></button>
                </form>
            </section>
        </div>
        @if($mapEmbed)<section aria-label="Konumumuz" class="site-container pb-16"><h2 class="mb-5 text-2xl font-semibold">Bizi ziyaret edin</h2><div class="overflow-hidden rounded-lg border border-slate-200 [&_iframe]:h-96 [&_iframe]:w-full">{!! $mapEmbed !!}</div></section>@endif
    </main>
    <x-site.footer :general="$general" :branding="$branding" :contact="$contact" :phone="$phone" :email="$email" :social-links="$socialLinks" :navigation-pages="$navigationPages" />
</x-site.layout>
