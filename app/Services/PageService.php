<?php

namespace App\Services;

use App\Models\Page;
use App\Settings\SeoSettings;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;

final class PageService
{
    public function __construct(private readonly SeoSettings $seo) {}

    /** @return array{page:Page,title:string,description:string,content:string} */
    public function getDetail(string $slug): array
    {
        $page = Page::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $title = ($page->meta_title ?: $page->title).($this->seo->title_suffix ? ' '.$seo->title_suffix : '');
        $content = Page::sanitizeContent(RichContentRenderer::make($page->content)->toHtml());
        $description = $page->meta_description ?: Str::limit(trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 160);

        return compact('page', 'title', 'description', 'content');
    }
}
