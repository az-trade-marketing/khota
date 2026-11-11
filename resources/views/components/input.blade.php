@props(['label' => null, 'name' => null, 'hint' => null, 'type' => 'text', 'model' => null, 'ltr' => false])
@php($id = $attributes->get('id') ?? 'f-'.str_replace(['.', '[', ']'], '-', $model ?? $name ?? uniqid()))
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="block text-sm font-bold mb-1">{{ $label }}</label>@endif
    <input id="{{ $id }}" type="{{ $type }}" @if ($model) wire:model="{{ $model }}" @endif @if ($name) name="{{ $name }}" @endif
        {{ $attributes->except(['class', 'id']) }} @if ($ltr) dir="ltr" style="text-align: right" @endif
        class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3 focus:border-accent focus:outline-none">
    @if ($hint)<div class="text-xs text-muted mt-1 leading-5">{{ $hint }}</div>@endif
    @if ($model)<x-field-error :name="$model" />@endif
</div>
