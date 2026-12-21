<?php

use App\Mail\ContactMessage;
use App\Models\Category;
use App\Models\Product;
use App\Settings\ContactSettings;
use App\Settings\SocialMediaSettings;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Mailer\Exception\TransportException;

uses(RefreshDatabase::class);

function contactFormInput(): array
{
    $contact = app(ContactSettings::class);
    $contact->email = 'office@example.test';
    $contact->save();
    $response = test()->get(route('contact.show'))->assertOk();
    test()->withCookie(config('session.cookie'), session()->getId());
    test()->travel(4)->seconds();

    return ['full_name' => 'Ayşe Yılmaz', 'email' => 'visitor@example.test', 'phone' => '+90 555 123 45 67',
        'subject' => 'Proje hakkında', 'message' => 'Elektrik malzemeleri hakkında bilgi almak istiyorum.',
        'website' => '', 'form_token' => $response->viewData('formToken')];
}

test('contact page shows settings and an accessible csrf protected form', function () {
    $contact = app(ContactSettings::class);
    $contact->phone = '+90 212 555 12 34';
    $contact->alternative_phone = '+90 212 555 12 35';
    $contact->whatsapp = '+90 555 123 45 67';
    $contact->email = 'office@example.test';
    $contact->fax = '0212 555 12 36';
    $contact->address = 'Örnek adres';
    $contact->google_maps_embed = '<iframe src="https://www.google.com/maps/embed?pb=test" onload="alert(1)"></iframe>';
    $contact->working_hours['monday'] = ['opening_time' => '09:00', 'closing_time' => '18:00', 'is_closed' => false];
    $contact->save();

    $this->get(route('contact.show'))->assertOk()->assertSee('name="_token"', false)
        ->assertSee('name="form_token"', false)->assertSee('Ad soyad')->assertSee('Mesajınız')
        ->assertSee('tel:+902125551234')->assertSee('tel:+902125551235')->assertSee('https://wa.me/905551234567')
        ->assertSee('office@example.test')->assertSee('0212 555 12 36')->assertSee('Örnek adres')
        ->assertSee('Pazartesi')->assertSee('Pazar')->assertSee('09:00 – 18:00')->assertSee('Kapalı')
        ->assertSee('https://www.google.com/maps/embed?pb=test')->assertDontSee('onload=', false)
        ->assertSee('href="'.route('contact.show').'"', false);
});

test('contact messages are sent to settings recipient using smtp and visitor reply to', function () {
    Mail::fake();
    config(['mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Ahmetoğlu']);
    $data = contactFormInput();

    $this->post(route('contact.store'), [...$data, 'to' => 'attacker@example.test', 'from' => 'attacker@example.test'])
        ->assertRedirect(route('contact.show'))->assertSessionHas('contact_success')->assertSessionMissing('_old_input');
    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('office@example.test')
        && $mail->hasReplyTo('visitor@example.test') && $mail->details['message'] === $data['message'] && $mail->mailer === config('mail.default'));
    Mail::assertSentCount(1);
    Mail::assertNothingQueued();
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('pages', 0);
});

test('validation errors are Turkish and preserve input only in the response', function () {
    app()->setLocale('tr');
    Mail::fake();
    $data = contactFormInput();
    $this->post(route('contact.store'), [...$data, 'email' => 'invalid', 'full_name' => ''])
        ->assertUnprocessable()->assertViewHas('errors', fn (ViewErrorBag $errors): bool => $errors->has('email') && $errors->has('full_name'))
        ->assertSee('ad soyad alanı zorunludur.')->assertSee('Geçerli bir e-posta')->assertSee($data['message'])
        ->assertSessionMissing('_old_input');
    Mail::assertNothingSent();
});

test('mail uses configured sender instead of visitor address', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'array', 'mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Ahmetoğlu']);
    Mail::purge('smtp');
    $data = contactFormInput();

    $this->post(route('contact.store'), $data)->assertRedirect(route('contact.show'));

    $message = Mail::mailer('smtp')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getFrom()[0]->getAddress())->toBe('sender@example.test');
    expect($message->getReplyTo()[0]->getAddress())->toBe('visitor@example.test');
    expect($message->getTo()[0]->getAddress())->toBe('office@example.test');
});

test('contact spam controls reject honey pots and invalid tokens', function (string $field, string $value) {
    Mail::fake();
    $data = contactFormInput();
    $this->post(route('contact.store'), [...$data, $field => $value])->assertUnprocessable()
        ->assertViewHas('errors', fn (ViewErrorBag $errors): bool => $errors->has($field));
    Mail::assertNothingSent();
})->with([['website', 'https://spam.example'], ['form_token', 'invalid-token'], ['form_token', '']]);

test('contact tokens reject submissions that are too fast or expired', function (int $seconds) {
    Mail::fake();
    $data = contactFormInput();
    $this->travel($seconds)->seconds();
    $this->post(route('contact.store'), $data)->assertUnprocessable()
        ->assertViewHas('errors', fn (ViewErrorBag $errors): bool => $errors->has('form_token'));
    Mail::assertNothingSent();
})->with([-4, 7201]);

test('contact endpoint limits submissions per ip with Turkish feedback', function () {
    Mail::fake();
    $data = contactFormInput();
    foreach (range(1, 3) as $attempt) {
        $this->post(route('contact.store'), [...$data, 'email' => 'invalid'])->assertUnprocessable();
    }
    $product = Product::factory()->for(Category::factory()->create(['is_active' => true]), 'category')->create();
    $this->post(route('contact.store'), [...$data, 'product_id' => $product->id])->assertSee($product->name)->assertTooManyRequests()->assertHeader('Retry-After')
        ->assertSee('Çok fazla deneme yaptınız.')->assertSessionMissing('_old_input');
    Mail::assertNothingSent();
});

test('missing recipient does not send or lose the message in the response', function () {
    Mail::fake();
    $data = contactFormInput();
    $contact = app(ContactSettings::class);
    $contact->email = null;
    $contact->save();

    $this->post(route('contact.store'), $data)->assertServiceUnavailable()->assertSee('İletişim formu şu anda kullanılamıyor.')
        ->assertSee($data['message'])->assertSessionMissing('_old_input');
    Mail::assertNothingSent();
});

test('smtp failure returns a Turkish error without flashing personal data', function () {
    $data = contactFormInput();
    $pending = Mockery::mock(PendingMail::class);
    Mail::shouldReceive('mailer')->with(config('mail.default'))->once()->andReturnSelf();
    Mail::shouldReceive('to')->with('office@example.test')->once()->andReturn($pending);
    $pending->shouldReceive('send')->once()->andThrow(new TransportException('SMTP failure'));

    $this->post(route('contact.store'), $data)->assertServiceUnavailable()->assertSee('Mesajınız gönderilemedi.')
        ->assertSee($data['message'])->assertSessionMissing('_old_input');
});

test('form and email escape visitor html and reject header injection', function () {
    Mail::fake();
    $data = contactFormInput();
    $this->post(route('contact.store'), [...$data, 'subject' => "Konu\r\nBcc: evil@example.test", 'message' => '<script>alert(1)</script>'])
        ->assertUnprocessable()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)', false);
    $mail = new ContactMessage([...$data, 'message' => '<script>alert(1)</script>']);
    $mail->assertSeeInHtml('&lt;script&gt;', false);
    $mail->assertDontSeeInHtml('<script>alert(1)', false);
    Mail::assertNothingSent();
});

test('csrf middleware rejects submissions without a valid csrf token', function () {
    Mail::fake();
    $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
    $this->post(route('contact.store'), [])->assertStatus(419)->assertSee('Oturum süresi doldu.');
    Mail::assertNothingSent();
});

test('teklif için seçilen ürün form hatasında korunur ve doğrulanmış bilgilerle e-postaya eklenir', function () {
    Mail::fake();
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->for($category, 'category')->create(['name' => 'Pano tipi lamba', 'product_code' => 'P-123']);
    $url = route('contact.show', ['product_id' => $product->id]);
    $this->get(route('product.show', $product->slug))->assertOk()->assertSee($url)->assertSee('Teklif al');
    $data = [...contactFormInput(), 'product_id' => $product->id, 'product_name' => 'Sahte ürün'];
    $this->get($url)->assertOk()->assertSee($product->name)->assertSee('name="product_id"', false);
    $this->post(route('contact.store'), [...$data, 'message' => ''])->assertUnprocessable()->assertSee($product->name);
    $this->post(route('contact.store'), $data)->assertRedirect(route('contact.show'));
    Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) use ($product): bool {
        $mail->assertSeeInHtml($product->name)->assertSeeInHtml('P-123')->assertDontSeeInHtml('Sahte ürün');

        return $mail->quoteProduct->is($product);
    });
});

test('gizli ürün için teklif gönderilmez', function () {
    Mail::fake();
    $product = Product::factory()->for(Category::factory()->create(['is_active' => false]), 'category')->create();
    $this->get(route('contact.show', ['product_id' => $product->id]))->assertNotFound();
    $this->post(route('contact.store'), [...contactFormInput(), 'product_id' => $product->id])->assertUnprocessable()->assertDontSee($product->name);
    Mail::assertNothingSent();
});

test('iletişim menü bağlantısı ve sosyal ikonlar erişilebilir ad taşır', function () {
    $social = app(SocialMediaSettings::class);
    $social->instagram_active = true;
    $social->instagram_url = 'https://www.instagram.com/example';
    $social->save();

    $this->get(route('contact.show'))->assertOk()
        ->assertSee('aria-label="Instagram (yeni sekmede açılır)"', false)
        ->assertSee('aria-label="Mobil menü"', false)
        ->assertSee('>İletişim</a>', false);
});
