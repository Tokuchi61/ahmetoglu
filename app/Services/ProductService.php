<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use App\Settings\ProductSettings;
use Illuminate\Database\Eloquent\Collection;

final class ProductService
{
    public function __construct(private readonly ProductListingService $listing) {}

    /** @return Collection<int,Product> */
    public function getFeaturedProducts(): Collection
    {
        return Product::publiclyVisible()->with('coverMedia')->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->limit(app(ProductSettings::class)->featured_limit)->get();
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
        $visible = $tree->ids();
        $product = Product::publiclyVisible($tree)->withExists('relatedProducts')->with($settings->show_attributes ? ['media', 'specifications'] : ['media'])->where('slug', $slug)->firstOrFail();
        if (! $settings->show_attributes) {
            $product->setRelation('specifications', new Collection);
        }
        $categories = $product->categories()->whereIntegerInRaw('categories.id', $visible)->get(['categories.id', 'categories.name', 'categories.slug']);
        $products = $settings->show_related && $product->related_products_exists
            ? $product->relatedProducts()->publiclyVisible($tree)->with('coverMedia')->orderBy('sort_order')
                ->orderBy('products.id')->limit($settings->related_limit)->get(['products.id', 'products.slug', 'products.name', 'products.product_code', 'products.is_featured', 'products.short_description', 'products.description'])
            : new Collection;

        $breadcrumbs = $tree->breadcrumbs($tree->find($categories->first()?->id));

        return ['catalogGroups' => $tree->footerGroups(), 'breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'content' => Page::sanitizeContent($product->description ?? '')];
    }
}
