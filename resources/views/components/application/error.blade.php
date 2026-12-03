@props(['id', 'message' => null])
<div id="{{ $id }}" class="application-form__error" data-error-line @if (! filled($message)) hidden @endif>
    <flux:icon.exclamation-circle variant="micro" class="application-form__error-icon" aria-hidden="true" />
    <span data-error-message>{{ $message }}</span>
</div>
