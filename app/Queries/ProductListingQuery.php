<?php

namespace App\Queries;

use App\Models\Product;
use App\Services\CategoryTreeService;
use App\Services\ProductTotalCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ProductListingQuery
{
    public function __construct(private readonly ProductTotalCache $totals) {}

    /** Görünür kategoriye bağlı ürünlerin toplamını hesaplar. */
    public function total(CategoryTreeService $tree, ?int $branch, string $search): ?int
    {
        if ($branch !== null) {
            return null;
        }

        $ids = $tree->ids();

        return $this->totals->remember($ids, $search, fn (): int => $search === '' ? $this->countVisible($ids) : $this->build($tree, null, $search, 'catalog')->reorder()->count());
    }

    /** @param list<int> $ids */
    private function countVisible(array $ids): int
    {
        return Product::query()->where('is_active', true)->whereIntegerInRaw('category_id', $ids)->count();
    }

    /** @return LengthAwarePaginator<int,Product> */
    public function paginate(CategoryTreeService $tree, ?int $branch, string $search, string $sort, int $size, int $page): LengthAwarePaginator
    {
        $total = $this->total($tree, $branch, $search);
        $query = $this->build($tree, $branch, $search, $sort);
        if ($page <= 100 || $branch !== null || $search !== '' || $sort !== 'catalog' || $query->getConnection()->getDriverName() !== 'mysql') {
            return $query->paginate($size, page: $page, total: $total);
        }
        $ids = $query->withoutEagerLoads()->select('products.id')->offset(($page - 1) * $size)->limit($size);
        $products = Product::query()->select(['id', 'slug', 'name', 'product_code', 'is_featured', 'sort_order', 'created_at'])
            ->whereIn('products.id', DB::query()->fromSub($ids, 'catalog_page')->select('id'))
            ->with('coverMedia')->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->get();

        return new LengthAwarePaginator($products, $total ?? 0, $size, $page, ['path' => request()->url()]);
    }

    public function build(CategoryTreeService $tree, ?int $branch, string $search, string $sort): Builder
    {
        $orderedScan = $branch === null && $search === '' && $sort === 'catalog';
        $query = Product::query()->select(['id', 'slug', 'name', 'product_code', 'is_featured', 'sort_order', 'created_at'])
            ->with('coverMedia');
        if ($orderedScan && $query->getConnection()->getDriverName() === 'mysql') {
            $query->forceIndex('products_catalog_order');
        }

        if ($search !== '') {
            if ($branch === null && $query->getConnection()->getDriverName() === 'mysql') {
                $query->forceIndex('products_search_cover');
            }
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn (Builder $query): Builder => $query->whereLike('name', $pattern)->orWhereLike('product_code', $pattern));
        }
        $query->publiclyVisible($tree, $branch);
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
