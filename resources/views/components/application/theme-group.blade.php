@props(['label'])
@php
    $previous = old('themes', []);
    $previous = is_array($previous) ? array_filter($previous, 'is_string') : [];
    $error = $errors->first('themes') ?: $errors->first('themes.*');
@endphp
<div id="themes" tabindex="-1" role="group" aria-labelledby="themes-label" aria-describedby="themes-error" @if ($error) data-invalid @endif>
    <flux:label id="themes-label">{{ $label }}</flux:label>
    <div class="application-form__checks">
        @foreach (\App\Support\Themes::all() as $theme)
            <x-application.checkbox name="themes[]" id="theme-{{ $loop->index }}" :value="$theme" :checked="in_array($theme, $previous, true)" :show-error="false">{{ $theme }}</x-application.checkbox>
        @endforeach
    </div>
    <x-application.error id="themes-error" :message="$error" />
</div>
