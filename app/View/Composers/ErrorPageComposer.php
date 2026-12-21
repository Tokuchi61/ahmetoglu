<?php

namespace App\View\Composers;

use Illuminate\View\View;

final class ErrorPageComposer
{
    public ?string $favicon = null;

    public function imageUrl(string $field): ?string
    {
        return null;
    }

    public function compose(View $view): void
    {
        $view->with([
            'general' => (object) [
                'site_name' => config('app.name', 'Ahmetoğlu'),
                'company_description' => null,
                'copyright_text' => null,
                'company_legal_name' => null,
            ],
            'branding' => $this,
            'seo' => null,
            'metadata' => null,
            'schema' => null,
            'navigationPages' => collect(),
            'footerPages' => collect(),
            'catalogGroups' => collect(),
            'contact' => (object) ['phone' => null],
            'phone' => null,
            'email' => null,
            'socialLinks' => [],
        ]);
    }
}
