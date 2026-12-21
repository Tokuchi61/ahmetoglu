<?php

namespace App\Services;

use App\Models\Category;
use App\Settings\ProductSettings;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CategoryTreeService
{
    /** @var array<int, stdClass> */
    private array $visible = [];

    /** @var array<int, list<stdClass>> */
    private array $children = [];

    /** @var array<int, Category> */
    private array $models = [];

    public function __construct(?string $detailSlug = null)
    {
        $groups = [];
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')->orderBy('id')
            ->toBase()->select(['id', 'parent_id', 'name', 'slug', 'canonical_url']);
        if ($detailSlug !== null) {
            foreach (['description', 'meta_title', 'meta_description', 'og_title', 'og_description', 'og_image_alt', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'] as $field) {
                $categories->selectRaw("CASE WHEN slug = ? THEN $field END AS $field", [$detailSlug]);
            }
        }
        foreach ($categories->get() as $item) {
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

        if (! app(ProductSettings::class)->show_empty_categories) {
            $filled = [];
            $ids = DB::table('products')->whereNull('deleted_at')->where('is_active', true)->whereNotNull('category_id')->distinct()->pluck('category_id');
            foreach ($ids as $id) {
                while (isset($this->visible[$id]) && ! isset($filled[$id])) {
                    $filled[$id] = true;
                    $id = $this->visible[$id]->parent_id;
                }
            }
            $this->visible = array_intersect_key($this->visible, $filled);
            foreach ($this->children as $parent => $items) {
                $this->children[$parent] = array_values(array_filter($items, fn (stdClass $item): bool => isset($filled[$item->id])));
            }
        }
    }

    public function find(?int $id): ?Category
    {
        if (! isset($this->visible[$id])) {
            return null;
        }

        return $this->models[$id] ??= (new Category)->newFromBuilder((array) $this->visible[$id]);
    }

    public function bySlug(string $slug): ?Category
    {
        foreach ($this->visible as $item) {
            if ($item->slug === $slug) {
                return $this->find($item->id);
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

    /** @return Collection<int, stdClass> */
    public function footerGroups(): Collection
    {
        return collect(array_slice($this->children[0] ?? [], 0, 4));
    }

    public function roots(?Category $selected, int $page): LengthAwarePaginator
    {
        $roots = $this->children[0] ?? [];
        $size = 20;
        while ($selected?->parent_id !== null) {
            $selected = $this->find($selected->parent_id);
        }
        $root = $selected ? $this->visible[$selected->id] : null;
        if ($page < 1 && $root !== null) {
            $page = intdiv(array_search($root, $roots, true), $size) + 1;
        }
        $page = max(1, min($page, (int) ceil(count($roots) / $size)));
        $items = array_slice($roots, ($page - 1) * $size, $size);
        if ($root !== null && ! in_array($root, $items, true)) {
            array_unshift($items, $root);
        }

        return new LengthAwarePaginator($items, count($roots), $size, $page, [
            'pageName' => 'category_page', 'path' => request()->url(),
        ]);
    }

    /** @return Collection<int, list<stdClass>> */
    public function navigation(?Category $selected, LengthAwarePaginator $roots): Collection
    {
        $levels = [0 => $roots->items()];
        $queue = $roots->items();
        for ($i = 0; $i < count($queue); $i++) {
            $parent = $queue[$i]->id;
            if (isset($this->children[$parent])) {
                $levels[$parent] = $this->children[$parent];
                array_push($queue, ...$this->children[$parent]);
            }
        }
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
