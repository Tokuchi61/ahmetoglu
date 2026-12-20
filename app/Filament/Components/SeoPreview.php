<?php

namespace App\Filament\Components;

use App\Services\CategoryTreeService;
use App\Services\Seo\SeoAnalysisService;
use App\Services\Seo\SeoService;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Filament\Schemas\Components\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

final class SeoPreview
{
    public static function make(string $kind, bool $profile): View
    {
        return View::make('filament.seo.preview')->columnSpanFull()->viewData(function (Component $livewire, ?Model $record) use ($kind, $profile): array {
            $draft = $profile ? ($livewire->data['seo'] ?? []) : [];
            $data = $profile ? ($draft['profiles'][$kind] ?? []) : ($livewire->data ?? []);
            if ($kind === 'product' && str_contains(app(SeoSettings::class)->templates['product'] ?? '', '{category_name}')) {
                $tree = new CategoryTreeService;
                $ids = array_intersect($tree->ids(), array_filter([$data['category_id'] ?? null]));
                if ($ids) {
                    $data['category_name'] = $tree->find(min($ids))?->name;
                }
            }
            $seo = app(SeoService::class)->resolve($kind, $data, $profile ? null : $record, $draft);
            $analysis = app(SeoAnalysisService::class)->analyze($seo, $data);
            $favicon = app(BrandingSettings::class)->imageUrl('favicon');

            return compact('seo', 'analysis', 'favicon', 'kind');
        });
    }
}
