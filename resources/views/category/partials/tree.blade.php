<ul @class(['ml-4 border-l border-slate-200 pl-1' => $parent])>
    @foreach($tree->get($parent, []) as $group)
        <li class="relative">
            <a @class(['catalog-category', 'pr-12' => $tree->has($group->id)]) href="{{ route('category.show', ['slug' => $group->slug, ...$filters]) }}" @if($category?->id === $group->id) aria-current="page" @endif>
                {{ $group->name }}
            </a>
            @if($tree->has($group->id))
                <details open class="group/branch">
                    <summary aria-label="{{ $group->name }} alt kategorilerini aç veya kapat" class="absolute top-0 right-0 grid size-12 list-none place-items-center rounded-lg text-electric hover:bg-blue-50 [&::-webkit-details-marker]:hidden">
                        <x-ui.icon name="chevron" class="size-4 group-open/branch:rotate-90" />
                    </summary>
                    @include('category.partials.tree', ['parent' => $group->id])
                </details>
            @endif
        </li>
    @endforeach
</ul>
