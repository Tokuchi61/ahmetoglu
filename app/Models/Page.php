<?php

namespace App\Models;

use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = ['title', 'slug', 'content', 'is_active', 'show_in_menu', 'show_in_footer', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'show_in_menu' => 'boolean', 'show_in_footer' => 'boolean'];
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
