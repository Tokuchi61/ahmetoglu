<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Shetabit\Visitor\Traits\Visitable;
use Spatie\MediaLibrary\HasMedia;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Page extends Model implements HasMedia
{
    use HasCatalogMedia;

    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use SoftDeletes;
    use Visitable;

    protected $fillable = ['title', 'slug', 'content', 'is_active', 'show_in_menu', 'show_in_footer', 'meta_title', 'meta_description', 'focus_keyword', 'og_title', 'og_description', 'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'];

    protected function casts(): array
    {
        return ['is_indexable' => 'integer', 'is_followable' => 'integer', 'use_title_suffix' => 'boolean', 'custom_social' => 'boolean', 'is_active' => 'boolean', 'show_in_menu' => 'boolean', 'show_in_footer' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            if ($page->isDirty('content')) {
                $page->content = static::sanitizeContent($page->content ?? '');
            }
        });
    }

    public static function sanitizeContent(string $content): string
    {
        return (new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowSafeElements()->allowRelativeLinks()
            ->withMaxInputLength(400000)
            ->dropElement('img')->dropElement('iframe')->dropElement('form')
            ->dropAttribute('style', '*')->dropAttribute('class', '*')))->sanitize($content);
    }
}
