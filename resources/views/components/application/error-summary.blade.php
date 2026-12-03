@php
    $items = [];
    $notes = [];
    foreach ($errors->messages() as $field => $messages) {
        if (in_array($field, ['submission', '_submission_token'], true)) {
            $notes[] = $messages[0];
        } else {
            $items[explode('.', $field, 2)[0]] ??= $messages[0];
        }
    }
    $count = count($items);
    $heading = match (true) {
        $count === 1 => 'One answer needs a look before you send.',
        $count > 1 => $count.' answers need a look before you send.',
        default => 'Some details need your attention.',
    };
@endphp
<div class="application-form__summary" data-error-summary tabindex="-1" role="group" aria-labelledby="error-summary-title"
    @if ($errors->any()) x-init="$nextTick(() => $el.focus())" @else hidden @endif>
    <flux:heading level="3" id="error-summary-title" data-summary-title>{{ $heading }}</flux:heading>
    <ul data-summary-list>
        @foreach ($items as $field => $message)
            <li><a href="#{{ $field }}">{{ $message }}</a></li>
        @endforeach
        @foreach ($notes as $note)
            <li data-summary-note>{{ $note }}</li>
        @endforeach
    </ul>
</div>
