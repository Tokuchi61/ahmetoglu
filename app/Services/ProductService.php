<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

final class ProductService
{
    public function __construct(private readonly ProductListingService $listing) {}

    /** @return Collection<int,Product> */
    public function getFeaturedProducts(): Collection
    {
        return Product::publiclyVisible()->with('coverMedia')->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get();
    }

    /**
     * @param  array{q:string,sort:string,per_page:int,category_page:int}  $filters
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
        $visible = $tree->ids();
        $product = Product::publiclyVisible($tree)->with(['media', 'specifications'])->where('slug', $slug)->firstOrFail();
        $categories = $product->categories()->whereIntegerInRaw('categories.id', $visible)->get();
        $products = $product->relatedProducts()->publiclyVisible($tree)->with('coverMedia')->orderBy('sort_order')->get();

        $breadcrumbs = $tree->breadcrumbs($categories->first());

        return ['catalogGroups' => $tree->footerGroups(), 'breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'title' => $product->meta_title ?: $product->name, 'description' => $product->meta_description ?: ($product->short_description ?: $product->name), 'content' => Page::sanitizeContent($product->description ?? '')];
    }
}
