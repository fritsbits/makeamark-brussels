<x-print.sheet title="Briefing for Makers" :kicker="'Make a Mark Brussels '.$briefing['edition']" :name="$briefing['name']" button="Print briefing">
    <section class="print-sheet__section">
        <flux:heading level="2" class="print-sheet__heading">Briefing for Makers</flux:heading>
        @if (filled($briefing['brief']))
            <div class="print-sheet__body">{{ $briefing['brief'] }}</div>
        @else
            <p class="print-sheet__empty">No refined briefing saved yet.</p>
        @endif
    </section>

    @foreach ([['Areas for improvement', $briefing['areas']], ['Skills needed', $briefing['skills']], ['Themes', $briefing['themes']], ['Languages', $briefing['languages']]] as [$heading, $items])
        @if ($items)
            <section class="print-sheet__section">
                <flux:heading level="2" class="print-sheet__heading">{{ $heading }}</flux:heading>
                <ul class="print-sheet__list">
                    @foreach ($items as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            </section>
        @endif
    @endforeach
</x-print.sheet>
