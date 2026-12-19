<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Queries\ProductListingQuery;
use App\Settings\ProductSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ProductService
{
    public function __construct(private readonly ProductListingService $listing, private readonly ProductListingQuery $cards) {}

    /** @return Collection<int,Product> */
    public function getFeaturedProducts(): Collection
    {
        return $this->cards->build(new CategoryTreeService, null, '', 'catalog')->limit(app(ProductSettings::class)->featured_limit)->get();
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
        if ($settings->show_related) {
            $query->addSelect(['has_related_links' => DB::table('related_products')
                ->selectRaw('1')->whereColumn('product_id', 'products.id')->limit(1)]);
        }
        $product = $query->firstOrFail();

        // Ağaç yalnızca etkin ve tüm üst kategorileri görünür kayıtları içerir.
        $categories = $product->categories()->allRelatedIds()
            ->map(fn (int $id): ?Category => $tree->find($id))->filter()->values();
        abort_if($categories->isEmpty(), 404);

        $product->load($settings->show_attributes ? ['media', 'specifications'] : ['media']);
        if (! $settings->show_attributes) {
            $product->setRelation('specifications', new Collection);
        }
        $products = $settings->show_related && $product->has_related_links
            ? $product->relatedProducts()->publiclyVisible($tree, probeByProduct: true)->with('coverMedia')->orderBy('sort_order')
                ->orderBy('products.id')->limit($settings->related_limit)->get(['products.id', 'products.slug', 'products.name', 'products.product_code', 'products.is_featured', 'products.short_description', 'products.description'])
            : new Collection;

        $breadcrumbs = $tree->breadcrumbs($tree->find($categories->first()?->id));

        return ['catalogGroups' => $tree->footerGroups(), 'breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'content' => Page::sanitizeContent($product->description ?? '')];
    }
}
