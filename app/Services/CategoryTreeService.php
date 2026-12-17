<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class CategoryTreeService
{
    /** @var array<int, Category> */
    private array $visible = [];

    /** @var array<int, list<Category>> */
    private array $children = [];

    public function __construct()
    {
        $groups = [];
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'slug', 'description']);
        foreach ($categories as $item) {
            $groups[(int) $item->parent_id][] = $item;
        }

        $queue = [0];
        for ($i = 0; $i < count($queue); $i++) {
            $parent = $queue[$i];
            foreach ($groups[$parent] ?? [] as $item) {
                $this->visible[$item->id] = $item;
                $this->children[$parent][] = $item;
                $queue[] = $item->id;
            }
        }
    }

    public function find(?int $id): ?Category
    {
        return $this->visible[$id] ?? null;
    }

    public function bySlug(string $slug): ?Category
    {
        foreach ($this->visible as $item) {
            if ($item->slug === $slug) {
                return $item;
            }
        }

        return null;
    }

    /** @return list<int> */
    public function ids(?int $root = null): array
    {
        if ($root === null) {
            return array_keys($this->visible);
        }
        if (! isset($this->visible[$root])) {
            return [];
        }
        $ids = [$root];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($this->children[$ids[$i]] ?? [] as $child) {
                $ids[] = $child->id;
            }
        }

        return $ids;
    }

    public function roots(?Category $selected, int $page): LengthAwarePaginator
    {
        $roots = $this->children[0] ?? [];
        $size = 20;
        while ($selected?->parent_id !== null) {
            $selected = $this->find($selected->parent_id);
        }
        if ($page < 1 && $selected !== null) {
            $page = intdiv(array_search($selected, $roots, true), $size) + 1;
        }
        $page = max(1, min($page, (int) ceil(count($roots) / $size)));
        $items = array_slice($roots, ($page - 1) * $size, $size);
        if ($selected !== null && ! in_array($selected, $items, true)) {
            array_unshift($items, $selected);
        }

        return new LengthAwarePaginator($items, count($roots), $size, $page, [
            'pageName' => 'category_page', 'path' => request()->url(),
        ]);
    }

    /** @return Collection<int, list<Category>> */
    public function navigation(?Category $selected, LengthAwarePaginator $roots): Collection
    {
        $levels = [0 => $roots->items()];
        while ($selected !== null) {
            if (isset($this->children[$selected->id])) {
                $levels[$selected->id] = $this->children[$selected->id];
            }
            $selected = $this->find($selected->parent_id);
        }

        return collect($levels);
    }

    /** @return list<array{label: string, url: string}> */
    public function breadcrumbs(?Category $category): array
    {
        $links = [];
        while ($category !== null) {
            $links[] = ['label' => $category->name, 'url' => route('category.show', $category->slug)];
            $category = $this->find($category->parent_id);
        }
        $links[] = ['label' => 'Ürünler', 'url' => route('product.index')];

        return array_reverse($links);
    }
}
