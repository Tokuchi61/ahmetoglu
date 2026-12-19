<?php

namespace App\Services;

use App\Models\Category;
use App\Queries\ProductListingQuery;
use App\Settings\ProductSettings;

final class ProductListingService
{
    public const SORTS = ['catalog' => 'Katalog sırası', 'newest' => 'En yeni', 'oldest' => 'En eski', 'az' => 'Ad (A–Z)', 'za' => 'Ad (Z–A)'];

    public const SIZES = [12, 24, 48];

    public function __construct(private readonly ProductListingQuery $listing) {}

    /**
     * @param  array{q:string,sort:string,per_page:int,category_page:int,page?:int}  $input
     * @return array<string,mixed>
     */
    public function build(CategoryTreeService $categories, array $input, ?Category $category = null): array
    {
        $settings = app(ProductSettings::class);
        $sorts = self::SORTS;
        $sizes = self::SIZES;
        $sort = $input['sort'];
        $size = $input['per_page'];
        $search = $input['q'];
        $filters = array_filter(['q' => $search, 'sort' => $sort === $settings->default_sort ? null : $sort, 'per_page' => $size === $settings->per_page ? null : $size], fn (int|string|null $value): bool => filled($value));

        $products = $this->listing->build($categories, $category?->id, $search, $sort)
            ->paginate($size, page: $input['page'] ?? 1, total: $this->listing->total($categories, $category?->id, $search))
            ->appends($filters);
        $roots = $categories->roots($category, $input['category_page'])
            ->appends($filters + ['page' => $products->currentPage()])->fragment('kategoriler');
        $tree = $categories->navigation($category, $roots);
        $title = $category?->name ?? 'Ürünler';
        $description = $category?->description ?: 'Ürün gruplarımızı ve teknik özelliklerini inceleyin.';

        $breadcrumbs = $category === null ? [] : $categories->breadcrumbs($categories->find($category->parent_id));

        $catalogGroups = $categories->footerGroups();

        return compact('catalogGroups', 'roots', 'breadcrumbs', 'category', 'tree', 'products', 'title', 'description', 'search', 'sort', 'sorts', 'size', 'sizes', 'filters');
    }
}
