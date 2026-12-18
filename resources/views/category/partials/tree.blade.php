<ul @class(['ml-4 border-l border-slate-200 pl-1' => $parent])>
    @foreach($tree->get($parent, []) as $group)
        <li>
            <a class="catalog-category" href="{{ route('category.show', ['slug' => $group->slug, ...$filters]) }}" @if($category?->id === $group->id) aria-current="page" @endif>
                {{ $group->name }}<x-ui.icon name="chevron" class="ml-auto size-4 shrink-0" />
            </a>
            @if($tree->has($group->id))
                @include('category.partials.tree', ['parent' => $group->id])
            @endif
        </li>
    @endforeach
</ul>
