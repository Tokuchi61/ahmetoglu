<?php

namespace App\Queries;

use App\Models\Product;
use App\Services\CategoryTreeService;
use Illuminate\Database\Eloquent\Builder;

final class ProductListingQuery
{
    /** Birden fazla görünür kategoriye bağlı ürünler toplamda yalnızca bir kez sayılır. */
    public function total(CategoryTreeService $tree, ?int $branch, string $search): ?int
    {
        if ($branch !== null || $search !== '') {
            return null;
        }

        // MySQL güncel olmayan istatistiklerle her ürün için ayrı kategori araması seçebiliyor.
        $count = Product::query()
            ->join('category_product', 'products.id', '=', 'category_product.product_id')
            ->where('products.is_active', true)
            ->whereIntegerInRaw('category_product.category_id', $tree->ids())
            ->selectRaw('/*+ JOIN_ORDER(category_product, products) */ COUNT(DISTINCT products.id) AS total')
            ->toBase()->first();

        return (int) $count->total;
    }

    public function build(CategoryTreeService $tree, ?int $branch, string $search, string $sort): Builder
    {
        $orderedScan = $branch === null && $search === '' && $sort === 'catalog';
        $query = Product::publiclyVisible($tree, $branch, probeByProduct: $orderedScan)->select(['id', 'slug', 'name', 'product_code', 'short_description', 'is_featured', 'sort_order', 'created_at'])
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
