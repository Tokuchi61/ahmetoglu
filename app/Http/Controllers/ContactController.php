<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessage;
use App\Models\Product;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactController extends Controller
{
    public function show(Request $request, GeneralSettings $general): View
    {
        $product = null;
        if ($request->filled('product_id')) {
            $id = filter_var($request->query('product_id'), FILTER_VALIDATE_INT);
            abort_unless($id && $id > 0, 404);
            $product = Product::publiclyVisible(probeByProduct: true)->with('coverMedia')->findOrFail($id);
        }

        return view('contact.index', ['quoteProduct' => $product, 'title' => 'İletişim | '.$general->site_name, 'description' => $general->site_name.' iletişim bilgileri, çalışma saatleri ve iletişim formu.']);
    }

    public function store(StoreContactRequest $request, ContactSettings $contact, GeneralSettings $general): RedirectResponse|Response
    {
        $data = $request->safe()->only(['full_name', 'email', 'phone', 'subject', 'message']);
        $viewData = ['quoteProduct' => $request->quoteProduct(), 'title' => 'İletişim | '.$general->site_name, 'formInput' => $data];
        if (! filter_var($contact->email, FILTER_VALIDATE_EMAIL)) {
            return response()->view('contact.index', [...$viewData, 'formError' => 'İletişim formu şu anda kullanılamıyor. Lütfen diğer iletişim kanallarımızı kullanın.'], 503);
        }
        try {
            Mail::mailer(config('mail.default'))->to($contact->email)->send(new ContactMessage($data, $request->quoteProduct()));
        } catch (TransportExceptionInterface|\InvalidArgumentException $exception) {
            Log::warning('İletişim e-postası gönderilemedi.', ['exception_type' => $exception::class]);

            return response()->view('contact.index', [...$viewData, 'formError' => 'Mesajınız gönderilemedi. Lütfen daha sonra tekrar deneyin veya bizi arayın.'], 503);
        }

        return to_route('contact.show')->with('contact_success', 'Mesajınız gönderildi. Bizimle iletişime geçtiğiniz için teşekkür ederiz.');
    }
}
