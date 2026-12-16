<?php

use App\Rules\GoogleMapsEmbed;
use Illuminate\Support\Facades\Validator;

test('map embeds discard active attributes and preserve only the approved source', function () {
    $embed = '<iframe src="https://www.google.com/maps/embed?pb=test&amp;lang=tr" onload="alert(1)" srcdoc="evil" style="position:fixed"></iframe>';

    $result = GoogleMapsEmbed::sanitize($embed);

    expect($result)->toContain('https://www.google.com/maps/embed?pb=test&amp;lang=tr', 'loading="lazy"', 'title="Şirket konumu"')
        ->not->toContain('onload', 'srcdoc', 'position:fixed');
    expect(GoogleMapsEmbed::sanitize($result))->toBe($result);
});

test('unsafe map embeds are rejected with a Turkish validation message', function (string $embed) {
    $validator = Validator::make(['map' => $embed], ['map' => [new GoogleMapsEmbed]]);

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('map'))->toBe('Yalnızca HTTPS üzerinden geçerli bir Google Maps iframe kodu girin.');
})->with([
    'script URL' => '<iframe src="javascript:alert(1)"></iframe>',
    'external host' => '<iframe src="https://example.com/maps/embed"></iframe>',
    'deceptive suffix' => '<iframe src="https://www.google.com.evil.test/maps/embed"></iframe>',
    'credentials' => '<iframe src="https://evil@www.google.com/maps/embed"></iframe>',
    'insecure transport' => '<iframe src="http://www.google.com/maps/embed"></iframe>',
    'redirect endpoint' => '<iframe src="https://www.google.com/url?q=evil"></iframe>',
    'script sibling' => '<iframe src="https://www.google.com/maps/embed"></iframe><script>alert(1)</script>',
    'multiple frames' => '<iframe src="https://www.google.com/maps/embed"></iframe><iframe src="https://evil.test"></iframe>',
    'entity declaration' => '<!DOCTYPE x [<!ENTITY test SYSTEM "file:///etc/passwd">]><iframe></iframe>',
    'no iframe' => '<img src=x onerror=alert(1)>',
    'custom port' => '<iframe src="https://www.google.com:8443/maps/embed"></iframe>',
]);
