<?php

namespace App\Services;

use App\Models\Page;
use Filament\Forms\Components\RichEditor\RichContentRenderer;

final class PageService
{
    /** @return array{page:Page,content:string} */
    public function getDetail(string $slug): array
    {
        $page = Page::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $content = Page::sanitizeContent(RichContentRenderer::make($page->content)->toHtml());

        return compact('page', 'content');
    }
}
