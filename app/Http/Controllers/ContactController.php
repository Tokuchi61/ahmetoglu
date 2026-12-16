<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessage;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactController extends Controller
{
    public function show(GeneralSettings $general): View
    {
        return view('contact', ['title' => 'İletişim | '.$general->site_name, 'description' => $general->site_name.' iletişim bilgileri, çalışma saatleri ve iletişim formu.']);
    }

    public function store(StoreContactRequest $request, ContactSettings $contact, GeneralSettings $general): RedirectResponse|Response
    {
        $data = $request->safe()->only(['full_name', 'email', 'phone', 'subject', 'message']);
        $viewData = ['title' => 'İletişim | '.$general->site_name, 'formInput' => $data];
        if (! filter_var($contact->email, FILTER_VALIDATE_EMAIL)) {
            return response()->view('contact', [...$viewData, 'formError' => 'İletişim formu şu anda kullanılamıyor. Lütfen diğer iletişim kanallarımızı kullanın.'], 503);
        }
        try {
            Mail::mailer('smtp')->to($contact->email)->send(new ContactMessage($data));
        } catch (TransportExceptionInterface|\InvalidArgumentException $exception) {
            Log::warning('İletişim e-postası gönderilemedi.', ['exception_type' => $exception::class]);

            return response()->view('contact', [...$viewData, 'formError' => 'Mesajınız gönderilemedi. Lütfen daha sonra tekrar deneyin veya bizi arayın.'], 503);
        }

        return to_route('contact.show')->with('contact_success', 'Mesajınız gönderildi. Bizimle iletişime geçtiğiniz için teşekkür ederiz.');
    }
}
