@php($preview = \App\Support\PreviewClock::state(request()))
@if ($preview)
    <div class="preview-banner" role="status">
        <div class="preview-banner__inner container">
            @if ($preview['organiser'] ?? false)
                <flux:text class="preview-banner__text"><strong>Organiser preview of {{ $preview['at']->format('j F Y \a\t H:i') }} Brussels.</strong> Applications you send are real and get a receipt email.</flux:text>
                <flux:link class="preview-banner__leave" href="{{ route('organiser-preview.leave') }}">Leave preview</flux:link>
            @elseif ($preview['at'])
                <flux:text class="preview-banner__text"><strong>Preview of {{ $preview['at']->format('j F Y \a\t H:i') }} Brussels.</strong> Submissions use the real time.</flux:text>
                <flux:link class="preview-banner__leave" href="{{ request()->url() }}">Leave preview</flux:link>
            @else
                <flux:text class="preview-banner__text"><strong>Preview date not understood.</strong> “{{ \Illuminate\Support\Str::limit($preview['raw'], 40) }}” is ignored and the real time is shown. Use <code>preview_at=2026-12-05T09:00</code>.</flux:text>
                <flux:link class="preview-banner__leave" href="{{ request()->url() }}">Leave preview</flux:link>
            @endif
        </div>
    </div>
@endif
