<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ProductSettings extends Settings
{
    public int $per_page;

    public string $default_sort;

    public int $featured_limit;

    public int $related_limit;

    public bool $show_code;

    public bool $show_attributes;

    public bool $show_quote;

    public bool $show_related;

    public bool $show_share;

    public bool $show_empty_categories;

    public bool $search_enabled;

    public static function group(): string
    {
        return 'product';
    }
}
