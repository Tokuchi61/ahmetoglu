<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function index(Request $request, ?string $slug = null): View
    {
        $categories = Category::publiclyVisible()->orderBy('sort_order')->orderBy('name')->get();
        $category = $slug === null ? null : $categories->firstWhere('slug', '===', $slug);
        abort_if($slug !== null && ! $category, 404);

        $sorts = ['catalog' => 'Katalog sırası', 'newest' => 'En yeni', 'oldest' => 'En eski', 'az' => 'Ad (A–Z)', 'za' => 'Ad (Z–A)'];
        $sizes = [12, 24, 48];
        $sort = in_array($request->query('sort'), array_keys($sorts), true) ? $request->query('sort') : 'catalog';
        $size = $request->integer('per_page', 12);
        $size = in_array($size, $sizes, true) ? $size : 12;
        $search = $request->query('q');
        $search = is_string($search) ? Str::substr(Str::squish($search), 0, 100) : '';
        $filters = array_filter(['q' => $search, 'sort' => $sort === 'catalog' ? null : $sort, 'per_page' => $size === 12 ? null : $size], fn (int|string|null $value): bool => filled($value));

        $query = Product::publiclyVisible()->with('media');
        if ($category) {
            $query->whereHas('categories', fn (Builder $query): Builder => $query->whereIn('categories.id', $category->visibleBranchIds()));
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
        $products = $query->paginate($size)->appends($filters);
        $tree = $categories->groupBy(fn (Category $item): int => (int) $item->parent_id);
        $title = $category?->name ?? 'Ürünler';
        $description = $category?->description ?: 'Ürün gruplarımızı ve teknik özelliklerini inceleyin.';

        $breadcrumbs = $slug === null ? [] : $this->breadcrumbs($categories->find($category->parent_id), $categories);

        return view('catalog', compact('breadcrumbs', 'category', 'tree', 'products', 'title', 'description', 'search', 'sort', 'sorts', 'size', 'sizes', 'filters'));
    }

    public function show(string $slug): View
    {
        $product = Product::publiclyVisible()->with(['media', 'specifications'])->where('slug', $slug)->firstOrFail();
        $categories = $product->categories()->publiclyVisible()->get();
        $products = $product->relatedProducts()->publiclyVisible()->with('media')->orderBy('sort_order')->get();

        $breadcrumbs = $this->breadcrumbs($categories->first(), Category::publiclyVisible()->get(['id', 'name', 'slug', 'parent_id']));

        return view('catalog', ['breadcrumbs' => $breadcrumbs, 'product' => $product, 'categories' => $categories, 'products' => $products, 'title' => $product->meta_title ?: $product->name, 'description' => $product->meta_description ?: ($product->short_description ?: $product->name), 'content' => Page::sanitizeContent($product->description ?? '')]);
    }

    /** @return list<array{label: string, url: string}> */
    private function breadcrumbs(?Category $category, Collection $visible): array
    {
        $byId = $visible->keyBy('id');
        $links = [];
        while ($category !== null) {
            $links[] = ['label' => $category->name, 'url' => route('catalog.index', $category->slug)];
            $category = $byId->get($category->parent_id);
        }
        $links[] = ['label' => 'Ürünler', 'url' => route('catalog.index')];

        return array_reverse($links);
    }
}
