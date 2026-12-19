<?php

namespace App\Queries;

use App\Models\Product;
use App\Services\CategoryTreeService;
use Illuminate\Database\Eloquent\Builder;

final class ProductListingQuery
{
    /** Genel toplamda tekilleştirilmiş bağlantılar, sıralı sayfada ise indeks üzerinden erken durma kullanılır. */
    public function total(CategoryTreeService $tree, ?int $branch, string $search): ?int
    {
        if ($branch !== null || $search !== '') {
            return null;
        }

        return Product::publiclyVisible($tree, materializeIds: true)->count();
    }

    public function build(CategoryTreeService $tree, ?int $branch, string $search, string $sort): Builder
    {
        $orderedScan = $branch === null && $search === '' && $sort === 'catalog';
        $query = Product::publiclyVisible($tree, $branch, orderedScan: $orderedScan)->select(['id', 'slug', 'name', 'product_code', 'short_description', 'is_featured', 'sort_order', 'created_at'])
            ->selectRaw('CASE WHEN short_description IS NULL OR ASCII(short_description) <= 32 THEN description END AS description')
            ->with('coverMedia');
        if ($orderedScan && $query->getConnection()->getDriverName() === 'mysql') {
            $query->forceIndex('products_catalog_order');
        }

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
