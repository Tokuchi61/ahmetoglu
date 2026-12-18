<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SeoSettings extends Settings
{
    public ?string $meta_title;

    public ?string $meta_description;

    public ?string $title_suffix;

    public bool $indexing_enabled;

    public ?string $google_verification_code;

    public ?string $bing_verification_code;

    public array $templates;

    public array $profiles;

    public bool $sitemap_enabled;

    public bool $schema_enabled;

    public ?string $robots_disallow;

    public static function group(): string
    {
        return 'seo';
    }
}
