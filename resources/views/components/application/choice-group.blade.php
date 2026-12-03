@props(['name', 'label', 'prefix', 'options', 'hint' => null, 'required' => true, 'when' => null])
@aware(['definition' => null])
@php
    $previous = old($name, []);
    $previous = is_array($previous) ? array_filter($previous, 'is_string') : [];
    $error = $errors->first($name) ?: $errors->first($name.'.*');
@endphp
<div id="{{ $name }}" tabindex="-1" role="group" aria-labelledby="{{ $name }}-label" aria-describedby="{{ $name }}-error"
    data-application-group @if ($required) data-required data-msg-required="{{ $definition?->message($name, 'required') }}" @endif
    @if ($when) data-when="{{ $when }}" @endif @if ($error) data-invalid @endif>
    <flux:label id="{{ $name }}-label">{{ $label }} @if ($required)<span class="application-form__required-marker" aria-hidden="true">*</span>@endif</flux:label>
    @if ($hint)<flux:text class="application-form__hint">{{ $hint }}</flux:text>@endif
    <div class="application-form__checks">
        @foreach ($options as $value => $optionLabel)
            <x-application.checkbox :name="$name.'[]'" id="{{ $prefix }}-{{ $loop->index }}" :value="$value" :checked="in_array($value, $previous, true)" :show-error="false" group-error="{{ $name }}-error">{{ $optionLabel }}</x-application.checkbox>
        @endforeach
    </div>
    <x-application.error :id="$name.'-error'" :message="$error" />
</div>
