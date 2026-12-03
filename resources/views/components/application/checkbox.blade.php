@props(['name', 'id', 'value' => '1', 'checked' => false, 'required' => false, 'showError' => true, 'groupError' => 'themes-error'])
@aware(['definition' => null])
@php
    $errorKey = str_ends_with($name, '[]') ? substr($name, 0, -2) : $name;
    $error = $showError ? $errors->first($errorKey) : null;
    $invalid = $errors->has($errorKey) || $errors->has($errorKey.'.*');
    $describedBy = $showError ? $id.'-error' : $groupError;
@endphp
<div id="{{ $id }}" class="application-form__choice" tabindex="-1"
    @if ($required && $showError) data-application-check data-msg-required="{{ $definition?->message($name, 'accepted') }}" @endif
    @if ($invalid && $showError) data-invalid @endif>
    <label class="application-form__choice-row application-form__enhanced">
        <flux:checkbox id="{{ $id }}-control" :name="$name" :value="$value" :checked="$checked" :required="$required"
            :aria-required="$required ? 'true' : 'false'" :aria-invalid="$invalid ? 'true' : 'false'"
            aria-labelledby="{{ $id }}-label" aria-describedby="{{ $describedBy }}" />
        <span id="{{ $id }}-label">{{ $slot }} @if ($required)<span class="application-form__required-marker" aria-hidden="true">*</span>@endif</span>
    </label>
    <noscript>
        <label class="application-form__choice-row" for="{{ $id }}-native">
            <input type="checkbox" id="{{ $id }}-native" name="{{ $name }}" value="{{ $value }}" @checked($checked) @required($required) @if ($invalid) aria-invalid="true" @endif aria-describedby="{{ $describedBy }}">
            <span>{{ $slot }} @if ($required)<span class="application-form__required-marker" aria-hidden="true">*</span>@endif</span>
        </label>
    </noscript>
    @if ($showError)<x-application.error :id="$id.'-error'" :message="$error" />@endif
</div>
