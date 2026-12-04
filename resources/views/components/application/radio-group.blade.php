@props(['name', 'label', 'prefix', 'options', 'hint' => null, 'required' => true])
@aware(['definition' => null])
@php
    $previous = old($name, '');
    $previous = is_string($previous) ? $previous : '';
    $error = $errors->first($name);
@endphp
<div id="{{ $name }}" tabindex="-1"
    data-application-group data-radio-group @if ($required) data-required data-msg-required="{{ $definition?->message($name, 'required') }}" @endif
    @if ($error) data-invalid @endif>
    <flux:label id="{{ $name }}-label">{{ $label }} @if ($required)<span class="application-form__required-marker" aria-hidden="true">*</span>@endif</flux:label>
    @if ($hint)<flux:text class="application-form__hint">{{ $hint }}</flux:text>@endif
    <flux:radio.group :name="$name" :value="$previous" class="application-form__checks application-form__enhanced" aria-labelledby="{{ $name }}-label" aria-describedby="{{ $name }}-error">
        @foreach ($options as $value => $optionLabel)
            <div class="application-form__choice">
                <label class="application-form__choice-row">
                    <flux:radio :value="$value" :checked="$previous === (string) $value" id="{{ $prefix }}-{{ $loop->index }}" aria-labelledby="{{ $prefix }}-{{ $loop->index }}-label" />
                    <span id="{{ $prefix }}-{{ $loop->index }}-label">{{ $optionLabel }}</span>
                </label>
            </div>
        @endforeach
    </flux:radio.group>
    <noscript>
        <div class="application-form__checks">
            @foreach ($options as $value => $optionLabel)
                <div class="application-form__choice">
                    <label class="application-form__choice-row" for="{{ $prefix }}-{{ $loop->index }}-native">
                        <input type="radio" id="{{ $prefix }}-{{ $loop->index }}-native" name="{{ $name }}" value="{{ $value }}" @checked($previous === (string) $value)>
                        <span>{{ $optionLabel }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </noscript>
    <x-application.error :id="$name.'-error'" :message="$error" />
</div>
