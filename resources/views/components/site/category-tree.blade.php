@props(['tree', 'selected', 'filters', 'parent' => 0])
<ul @class(['ml-4 border-l border-slate-200 pl-1' => $parent])>
    @foreach($tree->get($parent, []) as $group)
        <li>
            <a class="catalog-category" href="{{ route('catalog.index', ['slug' => $group->slug, ...$filters]) }}" @if($selected?->is($group)) aria-current="page" @endif>
                {{ $group->name }}<x-site.icon name="chevron" class="ml-auto size-4 shrink-0" />
            </a>
            @if($tree->has($group->id))
                <x-site.category-tree :tree="$tree" :selected="$selected" :filters="$filters" :parent="$group->id" />
            @endif
        </li>
    @endforeach
</ul>
