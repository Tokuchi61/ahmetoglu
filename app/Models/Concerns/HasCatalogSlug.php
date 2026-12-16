<?php

namespace App\Models\Concerns;

use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

trait HasCatalogSlug
{
    use HasSlug;

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()->generateSlugsFrom('name')->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(170)->doNotGenerateSlugsOnUpdate()->preventOverwrite();
    }
}
