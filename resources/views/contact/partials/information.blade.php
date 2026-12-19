<section aria-labelledby="contact-info-title" class="min-w-0 rounded-2xl border border-slate-200 bg-white shadow-sm p-5 sm:p-8">
    <h2 id="contact-info-title" class="text-2xl font-semibold">Bize ulaşın</h2>
    <dl class="mt-6 grid gap-5 border-t border-slate-200 pt-7 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
        @if($phone)<div><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-ui.icon name="phone" class="size-4 text-electric" />Telefon</dt><dd><a href="{{ $phone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->phone }}</a></dd></div>@endif
        @if($alternativePhone)<div><dt class="mb-2 text-sm text-slate-500">Alternatif telefon</dt><dd><a href="{{ $alternativePhone }}" class="inline-flex min-h-10 items-center font-semibold hover:text-electric">{{ $contact->alternative_phone }}</a></dd></div>@endif
        @if($email)<div class="min-w-0"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-ui.icon name="mail" class="size-4 text-electric" />E-posta</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-10 items-center text-sm font-semibold break-all hover:text-electric">{{ $email }}</a></dd></div>@endif
        @if($whatsappUrl)<div><dt class="mb-2 text-sm text-slate-500">WhatsApp</dt><dd><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold hover:text-electric">{{ $contact->whatsapp }}<span class="sr-only"> (yeni sekmede açılır)</span><x-ui.icon class="size-4" /></a></dd></div>@endif
        @if($contact->fax)<div><dt class="mb-2 text-sm text-slate-500">Faks</dt><dd class="text-sm leading-7">{{ $contact->fax }}</dd></div>@endif
        @if($contact->address)<div class="sm:col-span-2 lg:col-span-1 xl:col-span-2"><dt class="mb-2 flex items-center gap-2 text-sm text-slate-500"><x-ui.icon name="pin" class="size-4 text-electric" />Adres</dt><dd class="text-sm leading-7 whitespace-pre-line">{{ $contact->address }}</dd>
            <dd><a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($contact->address) }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-electric hover:underline" target="_blank" rel="noopener noreferrer">Haritada görüntüle <span class="sr-only">(yeni sekmede açılır)</span><x-ui.icon class="size-4 -rotate-45" /></a></dd></div>@endif
    </dl>
    @if(!$phone && !$email && !$contact->address)<p class="mt-4 text-sm leading-7 text-slate-600">İletişim bilgilerimiz yakında burada yer alacak.</p>@endif
    @include('contact.partials.working-hours')
</section>
