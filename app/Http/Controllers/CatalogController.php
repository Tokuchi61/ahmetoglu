<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Queries\ProductListingQuery;
use App\Services\CategoryTreeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function index(Request $request, CategoryTreeService $categories, ProductListingQuery $listing, ?string $slug = null): View
    {
        $category = $slug === null ? null : $categories->bySlug($slug);
        abort_if($slug !== null && ! $category, 404);

        $sorts = ['catalog' => 'Katalog sırası', 'newest' => 'En yeni', 'oldest' => 'En eski', 'az' => 'Ad (A–Z)', 'za' => 'Ad (Z–A)'];
        $sizes = [12, 24, 48];
        $sort = in_array($request->query('sort'), array_keys($sorts), true) ? $request->query('sort') : 'catalog';
        $size = $request->integer('per_page', 12);
        $size = in_array($size, $sizes, true) ? $size : 12;
        $search = $request->query('q');
        $search = is_string($search) ? Str::substr(Str::squish($search), 0, 100) : '';
        $filters = array_filter(['q' => $search, 'sort' => $sort === 'catalog' ? null : $sort, 'per_page' => $size === 12 ? null : $size], fn (int|string|null $value): bool => filled($value));

        $products = $listing->build($categories, $category?->id, $search, $sort)->paginate($size)->appends($filters);
        $roots = $categories->roots($category, $request->integer('category_page'))
            ->appends($filters + ['page' => $products->currentPage()])->fragment('kategoriler');
        $tree = $categories->navigation($category, $roots);
        $title = $category?->name ?? 'Ürünler';
        $description = $category?->description ?: 'Ürün gruplarımızı ve teknik özelliklerini inceleyin.';

        $breadcrumbs = $slug === null ? [] : $this->breadcrumbs($categories->find($category->parent_id), $categories);

        return view('catalog', compact('roots', 'breadcrumbs', 'category', 'tree', 'products', 'title', 'description', 'search', 'sort', 'sorts', 'size', 'sizes', 'filters'));
    }

    public function show(CategoryTreeService $tree, string $slug): View
    {
        $visible = $tree->ids();
        $product = Product::publiclyVisible($tree)->with(['media', 'specifications'])->where('slug', $slug)->firstOrFail();
        $categories = $product->categories()->whereIntegerInRaw('categories.id', $visible)->get();
        $products = $product->relatedProducts()->publiclyVisible($tree)->with('media')->orderBy('sort_order')->get();

        $breadcrumbs = $this->breadcrumbs($categories->first(), $tree);

        return view('catalog', ['breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'title' => $product->meta_title ?: $product->name, 'description' => $product->meta_description ?: ($product->short_description ?: $product->name), 'content' => Page::sanitizeContent($product->description ?? '')]);
    }

    /** @return list<array{label: string, url: string}> */
    private function breadcrumbs(?Category $category, CategoryTreeService $visible): array
    {
        $links = [];
        while ($category !== null) {
            $links[] = ['label' => $category->name, 'url' => route('catalog.index', $category->slug)];
            $category = $visible->find($category->parent_id);
        }
        $links[] = ['label' => 'Ürünler', 'url' => route('catalog.index')];

        return array_reverse($links);
    }
}
