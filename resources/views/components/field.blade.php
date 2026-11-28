@props(['name', 'label', 'hint' => null, 'required' => false])
@php $kesalahan = $errors->first($name); @endphp
<div {{ $attributes->merge(['class' => 'field'.($kesalahan ? ' has-error' : '')]) }}>
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    {{ $slot }}
    @if ($hint && ! $kesalahan)
        <small class="hint">{{ $hint }}</small>
    @endif
    @if ($kesalahan)
        <span class="field-error" id="{{ $name }}-error">
            <svg class="icon" aria-hidden="true" style="width:14px;height:14px;"><use href="#i-alert-triangle"></use></svg>
            {{ $kesalahan }}
        </span>
    @endif
</div>
