<?php

namespace App\Services;

use App\Models\Page;
use App\Services\Seo\SeoService;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;

final class PageService
{
    /** @return array{page:Page,content:string} */
    public function getDetail(string $slug): array
    {
        $page = Page::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $content = Page::sanitizeContent(RichContentRenderer::make($page->content)->toHtml());

        if (preg_match('~^\s*<(h[1-6]|p)\b[^>]*>(.*?)</\1\s*>~is', $content, $leading)
            && Str::lower(SeoService::plain($leading[2])) === Str::lower(Str::squish($page->title))) {
            $content = ltrim(substr($content, strlen($leading[0])));
        }

        return compact('page', 'content');
    }
}
