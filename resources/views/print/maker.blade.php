<x-print.sheet title="Maker sheet" :kicker="'Make a Mark Brussels '.$sheet['edition'].' · Maker'" :name="$sheet['name']" button="Print Maker sheet" compact>
    <dl class="print-sheet__facts">
        @foreach ($sheet['facts'] as $label => $value)
            <div class="print-sheet__fact">
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @foreach ($sheet['lists'] as $heading => $items)
        <section class="print-sheet__section">
            <flux:heading level="2" class="print-sheet__heading">{{ $heading }}</flux:heading>
            <ul class="print-sheet__list">
                @foreach ($items as $item)<li>{{ $item }}</li>@endforeach
            </ul>
        </section>
    @endforeach

    @if ($sheet['links'])
        <section class="print-sheet__section">
            <flux:heading level="2" class="print-sheet__heading">Portfolio and links</flux:heading>
            <ul class="print-sheet__links">
                @foreach ($sheet['links'] as $link)
                    <li>@if ($link['url'])<a href="{{ $link['url'] }}" rel="noopener noreferrer">{{ $link['text'] }}</a>@else{{ $link['text'] }}@endif</li>
                @endforeach
            </ul>
        </section>
    @endif

    @foreach ($sheet['texts'] as $heading => $text)
        <section class="print-sheet__section">
            <flux:heading level="2" class="print-sheet__heading">{{ $heading }}</flux:heading>
            <div class="print-sheet__body">{{ $text }}</div>
        </section>
    @endforeach
</x-print.sheet>
