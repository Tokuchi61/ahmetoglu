<?php

namespace App\Rules;

use Closure;
use DOMDocument;
use DOMElement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class GoogleMapsEmbed implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::sanitize($value) === null) {
            $fail('Yalnızca HTTPS üzerinden geçerli bir Google Maps iframe kodu girin.');
        }
    }

    public static function sanitize(string $embed): ?string
    {
        if (strlen($embed) > 10000 || preg_match('/<!DOCTYPE|<!ENTITY/i', $embed)) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;
            $document->loadHTML('<html><body>'.$embed.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $body = $document->getElementsByTagName('body')->item(0);
            $iframe = null;

            foreach ($body?->childNodes ?? [] as $node) {
                if ($node instanceof DOMElement && $node->tagName === 'iframe' && $iframe === null) {
                    $iframe = $node;
                } elseif (trim($node->textContent) !== '' || $node instanceof DOMElement) {
                    return null;
                }
            }

            if (! $iframe instanceof DOMElement || $document->getElementsByTagName('iframe')->length !== 1) {
                return null;
            }

            $source = $iframe->getAttribute('src');
            $url = parse_url($source);

            if (! filter_var($source, FILTER_VALIDATE_URL) || ! is_array($url)
                || ($url['scheme'] ?? '') !== 'https'
                || ! in_array($url['host'] ?? '', ['www.google.com', 'google.com', 'maps.google.com'], true)
                || isset($url['user']) || isset($url['pass']) || isset($url['port']) || isset($url['fragment'])
                || ! preg_match('~\A/maps/embed(?:/v1/(?:place|view|directions|streetview|search))?\z~D', $url['path'] ?? '')
                || preg_match('/[\x00-\x20\x7f]/', $source)) {
                return null;
            }

            return '<iframe src="'.htmlspecialchars($source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" width="600" height="450" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Şirket konumu" sandbox="allow-scripts allow-same-origin allow-popups" allowfullscreen></iframe>';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
