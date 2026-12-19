<section aria-labelledby="form-title" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <h2 id="form-title" class="text-2xl font-semibold">{{ isset($quoteProduct) ? 'Teklif talebiniz' : 'Bize yazın' }}</h2>
    @isset($quoteProduct)
        <div class="mt-5 flex items-center gap-4 rounded-lg bg-mist p-4">
            @if($photo = $quoteProduct->coverUrl('thumb'))
                <img src="{{ $photo }}" width="72" height="72" alt="" class="size-16 rounded-md bg-white object-contain">
            @endif
            <div class="min-w-0 wrap-anywhere">
                <a class="font-semibold hover:text-electric" href="{{ route('product.show', $quoteProduct->slug) }}">{{ $quoteProduct->name }}</a>
                @if($productSettings->show_code && filled($quoteProduct->product_code))<p class="mt-1 text-sm text-slate-600">{{ $quoteProduct->product_code }}</p>@endif
            </div>
            <a class="ml-auto grid size-11 shrink-0 place-items-center rounded-full hover:bg-white" aria-label="Ürün seçimini kaldır" href="{{ route('contact.show') }}"><x-ui.icon name="close" /></a>
        </div>
    @endisset
    <p class="mt-4 flex items-center gap-2 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2.5 text-sm text-ink"><x-ui.icon name="info" class="size-4 shrink-0 text-electric" /> Zorunlu alanlar etiketlerinde belirtilmiştir.</p>
    @if(session('contact_success'))
        <div role="status" tabindex="-1" data-form-feedback class="mt-6 flex gap-3 rounded-xl border border-green-200 border-l-4 border-l-green-600 bg-green-50 p-4 text-sm text-green-950">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-green-100"><x-ui.icon name="check" class="size-5" /></span>
            <div><h3 class="font-semibold">Mesajınız gönderildi</h3><p class="mt-1 leading-6">{{ session('contact_success') }}</p></div>
        </div>
    @endif
    @if(isset($formError) || $errors->any())
        <div role="alert" tabindex="-1" data-form-feedback aria-labelledby="form-errors-title" class="mt-6 flex gap-3 rounded-xl border border-red-200 border-l-4 border-l-red-600 bg-red-50 p-4 text-sm text-red-950">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-red-100"><x-ui.icon name="info" class="size-5" /></span>
            <div class="min-w-0 wrap-anywhere">
                <h3 id="form-errors-title" class="font-semibold">{{ isset($formError) ? 'Mesaj gönderilemedi' : 'Lütfen aşağıdaki alanları kontrol edin.' }}</h3>
                @isset($formError)<p class="mt-1 leading-6">{{ $formError }}</p>@endisset
                @if($errors->any())
                    <ul class="mt-2 list-inside list-disc space-y-2">
                        @foreach($errors->messages() as $field => $messages)
                            <li><a class="underline underline-offset-2" href="#{{ in_array($field, ['full_name', 'email', 'phone', 'subject', 'message']) ? $field : 'contact-form' }}">{{ $messages[0] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif
    @if(!$email)
        <div class="mt-6 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-ink">
            <x-ui.icon name="info" class="mt-0.5 size-5 shrink-0 text-electric" />
            <p><strong class="block">Form geçici olarak kullanılamıyor.</strong> Lütfen mevcut diğer iletişim kanallarımızı kullanın.</p>
        </div>
    @endif
    <form id="contact-form" method="POST" action="{{ route('contact.store') }}" class="mt-7 grid gap-5" data-contact-form novalidate>
        @csrf
        @isset($quoteProduct)
            <input type="hidden" name="product_id" value="{{ $quoteProduct->id }}">
        @endisset
        <input type="hidden" name="form_token" value="{{ $formToken }}" />
        <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true"><label for="website">Bu alanı boş bırakın</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off" /></div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.form-field name="full_name" label="Ad soyad" :value="$formInput['full_name'] ?? ''" :required="true" maxlength="100" autocomplete="name" />
            <x-ui.form-field name="email" label="E-posta" type="email" :value="$formInput['email'] ?? ''" :required="true" maxlength="254" autocomplete="email" />
        </div>
        <x-ui.form-field name="phone" label="Telefon" type="tel" :value="$formInput['phone'] ?? ''" maxlength="30" autocomplete="tel" />
        <x-ui.form-field name="subject" label="Konu" :value="$formInput['subject'] ?? (isset($quoteProduct) ? 'Teklif talebi' : '')" :required="true" maxlength="150" autocomplete="off" />
        <x-ui.form-field name="message" label="Mesajınız" :value="$formInput['message'] ?? ''" :required="true" :multiline="true" maxlength="5000" />
        <p class="text-xs leading-6 text-slate-500">Bilgileriniz yalnızca mesajınızı yanıtlamak için kullanılır. Lütfen mesajınıza hassas kişisel bilgi eklemeyin.</p>
        <button type="submit" @disabled(!$email) class="inline-flex min-h-12 cursor-pointer items-center justify-center gap-3 rounded-md bg-electric px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60"><span data-submit-label>{{ isset($quoteProduct) ? 'Teklif talebini gönder' : 'Mesajı gönder' }}</span><x-ui.icon class="size-4" /></button>
    </form>
</section>
