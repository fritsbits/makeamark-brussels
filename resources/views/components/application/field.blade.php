@props(['name', 'label', 'type' => 'text', 'rows' => null, 'required' => false, 'hint' => null, 'when' => null])
@aware(['definition' => null])
@php
    $previous = old($name, '');
    $value = is_scalar($previous) ? (string) $previous : '';
    $error = $errors->first($name);
    $kind = match ($type) { 'email' => 'email', 'url' => 'url', 'tel' => 'phone', default => null };
    $inputType = $type === 'url' ? 'text' : $type;
    $limit = (int) $attributes->get('maxlength', 0);
    $counts = $rows !== null && $limit >= 2000;
    $describedBy = ($hint ? $name.'-hint ' : '').($counts ? $name.'-counter ' : '').$name.'-error';
    $attributes = $attributes->merge([
        'data-application-control' => true,
        'data-kind' => $kind,
        'data-msg-required' => $required ? $definition?->message($name, 'required') : null,
        'data-when' => $when,
        'data-required' => $required && $when ? true : null,
        'data-msg-type' => $kind ? $definition?->message($name, $kind === 'phone' ? 'regex' : $kind) : null,
        'aria-invalid' => $error ? 'true' : 'false',
    ])->when($type === 'url', fn ($bag) => $bag->merge(['inputmode' => 'url', 'autocomplete' => 'url']));
@endphp
<flux:field class="application-form__field">
    <label for="{{ $name }}"><flux:label id="{{ $name }}-label">{{ $label }}@if ($required) <span class="application-form__required-marker" aria-hidden="true">*</span>@endif</flux:label></label>
    @if ($hint)<flux:text id="{{ $name }}-hint" class="application-form__hint">{{ $hint }}</flux:text>@endif
    @if ($type === 'select')
        <flux:select variant="default" :id="$name" :name="$name" :required="$required && ! $when" aria-labelledby="{{ $name }}-label" aria-describedby="{{ $describedBy }}" {{ $attributes }}>{{ $slot }}</flux:select>
    @elseif ($rows !== null)
        <flux:textarea :id="$name" :name="$name" :rows="$rows" :required="$required && ! $when" aria-labelledby="{{ $name }}-label" aria-describedby="{{ $describedBy }}" {{ $attributes }}>{{ $value }}</flux:textarea>
    @else
        <flux:input :id="$name" :name="$name" :type="$inputType" :value="$value" :required="$required && ! $when" aria-labelledby="{{ $name }}-label" aria-describedby="{{ $describedBy }}" {{ $attributes }} />
    @endif
    @if ($counts)<flux:text id="{{ $name }}-counter" class="application-form__counter" aria-live="polite" data-counter-for="{{ $name }}" data-limit="{{ $limit }}" hidden></flux:text>@endif
    <x-application.error :id="$name.'-error'" :message="$error" />
</flux:field>
