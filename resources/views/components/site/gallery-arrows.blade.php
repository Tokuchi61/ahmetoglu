@props(['expanded' => false])
<button type="button" data-step="-1" aria-label="{{ $expanded ? 'Önceki büyük görsel' : 'Önceki görsel' }}"
    @class(['gallery-control absolute top-1/2 -translate-y-1/2', 'left-0' => $expanded, 'left-2 sm:left-4' => !$expanded])>
    <x-site.icon name="chevron" class="size-5 rotate-180" />
</button>
<button type="button" data-step="1" aria-label="{{ $expanded ? 'Sonraki büyük görsel' : 'Sonraki görsel' }}"
    @class(['gallery-control absolute top-1/2 -translate-y-1/2', 'right-0' => $expanded, 'right-2 sm:right-4' => !$expanded])>
    <x-site.icon name="chevron" class="size-5" />
</button>
