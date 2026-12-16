<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Settings\SeoSettings;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class PublicPageController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(string $slug, SeoSettings $seo): View
    {
        $page = Page::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $title = ($page->meta_title ?: $page->title).($seo->title_suffix ? ' '.$seo->title_suffix : '');
        $content = Page::sanitizeContent(RichContentRenderer::make($page->content)->toHtml());
        $description = $page->meta_description ?: Str::limit(trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 160);

        return view('pages.show', compact('page', 'title', 'description', 'content'));
    }
}
