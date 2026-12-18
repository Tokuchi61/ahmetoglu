<?php

namespace App\Services\Seo;

final class SeoTemplateService
{
    public const TOKENS = ['{site_name}', '{site_slogan}', '{separator}'];

    public const FIELDS = ['product' => ['{product_name}', '{product_code}', '{category_name}'], 'category' => ['{category_name}'], 'page' => ['{page_title}'], 'catalog' => [], 'contact' => [], 'home' => []];

    /** @param array<string,string> $values */
    public function render(string $template, array $values): string
    {
        return trim(preg_replace('/(?:\s*\|\s*)+/u', ' | ', strtr($template, $values)), ' |');
    }
}
