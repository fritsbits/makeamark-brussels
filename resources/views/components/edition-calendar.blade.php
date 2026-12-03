@props(['edition', 'site', 'showDate' => true])
@php($calendar = new \App\Support\EditionCalendar($edition, $site))
<div {{ $attributes->class('edition-calendar') }} data-edition-calendar>
    <div class="edition-calendar__copy">
        @if ($showDate)
            <flux:text class="edition-calendar__date">{{ $edition['dates'] }}</flux:text>
        @endif
        <flux:text class="edition-calendar__hint">Save an all-day placeholder. Schedule to follow.</flux:text>
    </div>
    <div class="edition-calendar__actions">
        <div class="edition-calendar__enhanced">
            <flux:dropdown>
                <flux:button class="edition-calendar__button" type="button" icon="calendar-days" icon:trailing="chevron-down">Save the date</flux:button>
                <flux:menu class="edition-calendar__menu">
                    @foreach ($calendar->links() as $label => $href)
                        <flux:menu.item :href="$href" :target="str_ends_with($href, '.ics') ? null : '_blank'" rel="noopener noreferrer">{{ $label }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        </div>
        <noscript>
            <style>.edition-calendar__enhanced { display: none !important; }</style>
            <a class="edition-calendar__fallback" href="{{ route('edition.calendar', $edition['year']) }}">Download calendar file (.ics)</a>
        </noscript>
    </div>
</div>
