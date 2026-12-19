<?php

namespace App\Queries;

use App\Models\Product;
use App\Services\CategoryTreeService;
use Illuminate\Database\Eloquent\Builder;

final class ProductListingQuery
{
    public function build(CategoryTreeService $tree, ?int $branch, string $search, string $sort): Builder
    {
        $query = Product::publiclyVisible($tree, $branch)->select(['id', 'slug', 'name', 'product_code', 'short_description', 'is_featured', 'sort_order', 'created_at'])
            ->selectRaw('CASE WHEN short_description IS NULL OR ASCII(short_description) <= 32 THEN description END AS description')
            ->with('coverMedia');
        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn (Builder $query): Builder => $query->whereLike('name', $pattern)->orWhereLike('product_code', $pattern));
        }
        match ($sort) {
            'newest' => $query->latest()->orderByDesc('id'),
            'oldest' => $query->oldest()->orderBy('id'),
            'az' => $query->orderBy('name')->orderBy('id'),
            'za' => $query->orderByDesc('name')->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id'),
        };

        return $query;
    }
}
