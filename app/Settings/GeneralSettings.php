<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $company_legal_name;

    public ?string $site_slogan;

    public ?string $company_description;

    public ?string $copyright_text;

    public bool $maintenance_mode;

    public static function group(): string
    {
        return 'general';
    }
}
