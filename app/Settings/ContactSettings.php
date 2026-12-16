<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ContactSettings extends Settings
{
    public ?string $phone;

    public ?string $alternative_phone;

    public ?string $whatsapp;

    public ?string $email;

    public ?string $fax;

    public ?string $address;

    public ?string $google_maps_embed;

    /** @phpstan-var array<string, array{opening_time: ?string, closing_time: ?string, is_closed: bool}> */
    public array $working_hours;

    /** @return array<string, string> */
    public static function weekdays(): array
    {
        return [
            'monday' => 'Pazartesi', 'tuesday' => 'Salı', 'wednesday' => 'Çarşamba',
            'thursday' => 'Perşembe', 'friday' => 'Cuma', 'saturday' => 'Cumartesi', 'sunday' => 'Pazar',
        ];
    }

    public static function group(): string
    {
        return 'contact';
    }
}
