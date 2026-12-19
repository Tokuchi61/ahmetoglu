<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Settings\GeneralSettings;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\ViewErrorBag;

class StoreContactRequest extends FormRequest
{
    private ?Product $product = null;

    public function quoteProduct(): ?Product
    {
        return $this->product;
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['bail', 'nullable', 'integer', 'min:1', function (string $attribute, mixed $value, Closure $fail): void {
                $this->product = Product::publiclyVisible(probeByProduct: true)->find($value);
                if (! $this->product) {
                    $fail('Seçtiğiniz ürün artık yayında değil. Lütfen ürünü yeniden seçin.');
                }
            }],
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'not_regex:/[\r\n]/'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()\-.]{7,30}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:150', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['nullable', 'string', 'max:0'],
            'form_token' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    [$issuedAt, $sessionHash] = array_pad(explode('|', Crypt::decryptString($value), 2), 2, '');
                    $age = now()->timestamp - (int) $issuedAt;
                    if (! ctype_digit($issuedAt) || $age < 3 || $age > 7200 || ! hash_equals(hash('sha256', $this->session()->getId()), $sessionHash)) {
                        $fail('Form doğrulanamadı. Lütfen birkaç saniye bekleyip tekrar gönderin.');
                    }
                } catch (DecryptException) {
                    $fail('Form doğrulanamadı. Lütfen sayfayı yenileyip tekrar deneyin.');
                }
            }],
        ];
    }

    public static function issueToken(): string
    {
        return Crypt::encryptString(now()->timestamp.'|'.hash('sha256', request()->session()->getId()));
    }

    /** @return array<string, string> */
    public static function displayInput(Request $request): array
    {
        return collect($request->only(['full_name', 'email', 'phone', 'subject', 'message']))
            ->map(fn (mixed $value): string => is_string($value) ? $value : '')->all();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['product_id' => 'ürün numarası', 'full_name' => 'ad soyad', 'email' => 'e-posta', 'phone' => 'telefon', 'subject' => 'konu', 'message' => 'mesaj', 'form_token' => 'form doğrulama', 'website' => 'spam kontrolü'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['website.max' => 'Form doğrulanamadı. Lütfen tekrar deneyin.', 'form_token.required' => 'Formun süresi doldu. Lütfen sayfayı yenileyin.', 'email.email' => 'Geçerli bir e-posta adresi girin.', 'phone.regex' => 'Geçerli bir telefon numarası girin.', 'not_regex' => ':attribute alanı satır sonu içeremez.'];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->view('contact.index', [
            'title' => 'İletişim | '.app(GeneralSettings::class)->site_name,
            'quoteProduct' => $this->quoteProduct(),
            'formInput' => self::displayInput($this),
            'errors' => (new ViewErrorBag)->put('default', $validator->errors()),
        ], 422));
    }
}
