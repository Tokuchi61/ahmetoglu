<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

final class SlugHistoryService
{
    public function redirect(string $kind, string $slug): ?RedirectResponse
    {
        $model = match ($kind) {
            'product' => Product::class, 'category' => Category::class, 'page' => Page::class,
        };
        if ($model::where('slug', $slug)->exists()) {
            return null;
        }
        $id = DB::table('slug_histories')->where('kind', $kind)->where('slug', $slug)->value('record_id');
        if (! $id) {
            return null;
        }
        $query = match ($kind) {
            'product' => Product::publiclyVisible(probeByProduct: true),
            'category' => Category::publiclyVisible(),
            'page' => Page::where('is_active', true),
        };
        $record = $query->find($id);

        return $record ? redirect()->route($kind.'.show', ['slug' => $record->slug], 301) : null;
    }
}
