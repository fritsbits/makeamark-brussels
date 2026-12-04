@if ($submitted)
    @php($confirmation = \App\Support\ApplicationConfirmation::for($definition, $edition, $site))
    <div class="application-receipt" data-draft-clear="application-draft:{{ $definition->slug }}">
        <div class="application-receipt__celebration">
            <span class="application-receipt__stamp" aria-hidden="true"><flux:icon.check class="application-receipt__check" /></span>
            <flux:heading level="2" id="application-heading" class="h-display application-receipt__title">Application received.</flux:heading>
            <flux:text class="application-receipt__thanks" role="status">{{ $confirmation->saved }}</flux:text>
        </div>
        <div class="application-receipt__details">
            <div class="application-receipt__next">
                <flux:heading level="3" class="h-display application-receipt__subtitle">What happens next</flux:heading>
                <ol class="receipt-steps">
                    @foreach ($confirmation->steps as $step)
                        <li class="receipt-step receipt-step--{{ $step['key'] }}" style="--i: {{ $loop->index }}"@if ($step['key'] === 'selection') aria-current="step"@endif>
                            <span class="receipt-step__node" aria-hidden="true">
                                @if ($step['key'] === 'applied')
                                    <flux:icon.check class="receipt-step__icon" />
                                @elseif ($step['key'] === 'day')
                                    <flux:icon.calendar-days class="receipt-step__icon" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <div class="receipt-step__content">
                                <p class="receipt-step__when">{{ $step['when'] }}</p>
                                <flux:heading level="4" class="h-display receipt-step__title">{{ $step['title'] }}</flux:heading>
                                @if ($step['body'])
                                    <flux:text class="receipt-step__body">{{ $step['body'] }}</flux:text>
                                @endif
                                @if ($step['key'] === 'day')
                                    <x-edition-calendar :edition="$edition" :site="$site" :show-date="false" />
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($confirmation->steps[array_key_last($confirmation->steps)]['key'] !== 'day')
                    <x-edition-calendar :edition="$edition" :site="$site" />
                @endif
                @if ($confirmation->closing)
                    <flux:text class="application-receipt__closing">{{ $confirmation->closing }}</flux:text>
                @endif
                @if ($confirmation->signoff)
                    <flux:text class="application-receipt__signoff">{{ $confirmation->signoff }}</flux:text>
                @endif
            </div>
        @if (! empty($printableAnswers))
            <section class="print-sheet print-sheet--inline" aria-labelledby="print-answers-heading">
                <div class="print-sheet__intro">
                    <flux:heading level="3" id="print-answers-heading" class="print-sheet__heading">Your answers</flux:heading>
                    <flux:text>Keep a copy of what you submitted. We don’t email your answers.</flux:text>
                    <x-pill action="window.print()" class="print-sheet__toolbar">Print your answers</x-pill>
                </div>
                <dl class="print-sheet__answers">
                    @foreach ($printableAnswers as $row)
                        <div class="print-sheet__row">
                            <dt>{{ $row['label'] }}</dt>
                            <dd>{{ $row['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif
            <div class="application-receipt__delivery">
                @if ($emailSent)
                    <flux:text>A receipt email has been sent to the address you provided.</flux:text>
                @else
                    <flux:text>No receipt email has been sent. You don’t need to apply again.</flux:text>
                @endif
                <flux:text>Questions? Email <a href="mailto:{{ $confirmation->email }}">{{ $confirmation->email }}</a> or call {{ $confirmation->phoneContact }} <a href="{{ $confirmation->phoneHref() }}">{{ $confirmation->phone }}</a></flux:text>
            </div>
            <x-pill href="/">Back to the edition</x-pill>
        </div>
    </div>
@elseif ($applicationsOpen)
    @unless ($introRendered ?? false)
        @include('applications.context')
    @endunless
    @include($definition->formView())
@else
    <div class="application__notice" role="status">
        <strong>{{ $definition->followsEditionStatus ? $edition['pill']['label'] : 'Volunteer applications are closed for '.$edition['year'] }}</strong>
        @if ($definition->followsEditionStatus)
            <x-application-deadline :edition="$edition" />
        @endif
        @if ($errors->has('submission'))<p role="alert">{{ $errors->first('submission') }}</p>@endif
        @unless ($definition->followsEditionStatus)
            <p>Follow us on Instagram to hear when volunteer applications open for the next edition.</p>
            <x-pill :href="$site['instagramUrl']">Follow us on Instagram</x-pill>
        @elseif ($edition['status'] === 'preparing')
            <p>
                @if ($opens = \App\Content\ApplicationWindow::opens($edition))
                    We'll open the {{ $edition['year'] }} {{ $definition->noun }} applications on {{ $opens->format('j F Y') }} at {{ $opens->format('H:i') }}.
                @else
                    Applications aren't open yet.
                @endif
                Follow us on Instagram to hear first. Read what you commit to above, so you're ready to apply.
            </p>
            <x-pill :href="$site['instagramUrl']">Follow us on Instagram</x-pill>
        @elseif (\App\Content\ApplicationWindow::deadlinePassed($edition))
            <p>The deadline of {{ \App\Content\ApplicationWindow::deadlineDay($edition)->format('j F Y') }} has passed.</p>
        @else
            <p>Applications are not open right now. Please check this page for updates.</p>
        @endunless
        <p>Questions? <a href="mailto:{{ $site['email'] }}">Email the organising team</a>.</p>
    </div>
@endif
@if (! ($introRendered ?? false) && ! $applicationsOpen && ! $submitted)
    @include('applications.context')
@endif
