<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use App\Queries\ProductListingQuery;
use App\Settings\ProductSettings;
use Illuminate\Database\Eloquent\Collection;

final class ProductService
{
    public function __construct(private readonly ProductListingService $listing, private readonly ProductListingQuery $cards) {}

    /** @return Collection<int,Product> */
    public function getFeaturedProducts(?CategoryTreeService $tree = null): Collection
    {
        return $this->cards->build($tree ?? new CategoryTreeService, null, '', 'catalog')->limit(app(ProductSettings::class)->featured_limit)->get();
    }

    /**
     * @param  array{q:string,sort:string,per_page:int,category_page:int,page?:int}  $filters
     * @return array<string,mixed>
     */
    public function getListing(array $filters): array
    {
        return $this->listing->build(new CategoryTreeService, $filters);
    }

    /** @return array<string,mixed> */
    public function getDetail(string $slug): array
    {
        $tree = new CategoryTreeService;
        $settings = app(ProductSettings::class);
        $query = Product::where('slug', $slug)->where('is_active', true);
        $product = $query->firstOrFail();

        // Ağaç yalnızca etkin ve tüm üst kategorileri görünür kayıtları içerir.
        $category = $tree->find($product->category_id);
        abort_if($category === null, 404);
        $categories = collect([$category]);
        $product->load('media');
        if (! $settings->show_attributes) {
            $product->specifications = [];
        }
        $products = $settings->show_related
            ? Product::query()->where('category_id', $product->category_id)->whereKeyNot($product->id)
                ->publiclyVisible($tree)->with('coverMedia')->orderBy('sort_order')->orderBy('id')
                ->limit($settings->related_limit)->get(['id', 'slug', 'name', 'product_code', 'is_featured'])
            : new Collection;

        $breadcrumbs = $tree->breadcrumbs($tree->find($categories->first()?->id));

        return ['catalogGroups' => $tree->footerGroups(), 'breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'content' => Page::sanitizeContent($product->description ?? '')];
    }
}
