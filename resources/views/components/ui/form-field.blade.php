@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'multiline' => false])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">{{ $label }} @if($required)<span aria-hidden="true" class="ml-1 inline-flex rounded-md bg-blue-50 px-1.5 py-0.5 text-xs font-medium text-electric">Zorunlu</span>@endif</label>
    @if($multiline)
        <textarea id="{{ $name }}" name="{{ $name }}" rows="6" {{ $attributes->except('class') }} @required($required) @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="min-h-40 w-full rounded-md border border-slate-300 bg-white px-4 py-3 text-base text-ink focus:border-electric">{{ $value }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->except('class') }} @required($required) @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="min-h-12 w-full rounded-md border border-slate-300 bg-white px-4 py-3 text-base text-ink focus:border-electric" />
    @endif
    @error($name)<p id="{{ $name }}-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
