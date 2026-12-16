<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SocialMediaSettings extends Settings
{
    public ?string $facebook_url;

    public bool $facebook_active;

    public ?string $instagram_url;

    public bool $instagram_active;

    public ?string $youtube_url;

    public bool $youtube_active;

    public ?string $x_url;

    public bool $x_active;

    public static function group(): string
    {
        return 'social_media';
    }
}
