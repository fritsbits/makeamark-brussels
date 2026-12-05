@props(['definition', 'started', 'token', 'label', 'draft' => false])
<form class="application-form" method="POST" action="{{ route('audience.apply.submit', $definition->slug) }}" x-data="applicationForm"
    x-on:pageshow.window="pageshow()"
    @if ($draft) data-draft="application-draft:{{ $definition->slug }}" @if (session()->hasOldInput()) data-has-old @endif @endif>
    @csrf
    <input type="hidden" name="_submission_token" value="{{ $token }}">
    <noscript><style>.application-form__enhanced { display: none !important; }</style></noscript>
    <flux:text class="application-form__key">Questions marked <span class="application-form__required-marker">*</span> are required.</flux:text>
    @if ($draft)
        <flux:text class="application-form__draft-note" role="status" data-draft-note hidden>We restored the answers you hadn’t sent yet. They stay in this tab only.</flux:text>
    @endif
    {{ $slot }}
    <div class="application-form__send" data-send-area>
        <x-application.error-summary />
        <x-application.spam-protection :started="$started" :audience="$definition->slug" />
        <flux:button class="application-form__submit" type="submit" variant="primary" :loading="false" x-bind:disabled="submitting" x-bind:aria-busy="submitting.toString()">
            <flux:icon.loading class="application-form__spinner" aria-hidden="true" x-cloak x-show="submitting" />
            <span x-text="submitting ? 'Sending application…' : @js($label)">{{ $label }}</span>
        </flux:button>
        <flux:text class="application-form__sending" role="status" data-sending-note x-cloak x-show="submitting"
            x-text="slow ? 'Still sending. This can take a little longer, so please keep this page open.' : 'Sending your application. Please wait for confirmation.'"></flux:text>
    </div>
</form>
