@props(['audience' => null])
@inject('caseStudy', 'App\Content\SolumobCaseStudy')
@if ($caseStudy->isVisible() && ($audience === null || in_array($audience, ['makers', 'organisations'], true)))
    @if ($audience)
        @php
            $makers = $audience === 'makers';
            $media = fn ($image) => route('case-studies.solumob.media', $image, false);
        @endphp
        <aside class="case-invitation section-block" aria-label="A previous Make a Mark collaboration">
            <div class="case-invitation__inner">
                <div class="case-invitation__copy">
                    <p class="kicker case-invitation__kicker">Case study · Solumob Volontaires, 2019</p>
                    <flux:heading level="2" class="h-display case-invitation__title">{{ $makers ? 'Get a feel for the creative sprint.' : 'What can a day make?' }}</flux:heading>
                    <flux:text class="case-invitation__text">{{ $makers ? 'Meet the team behind Solumob’s website updates, photography and short film. See how the day unfolded.' : 'See how Solumob and four Makers turned a volunteer-recruitment challenge into practical communication materials.' }}</flux:text>
                    <a class="case-link" href="{{ route('case-studies.solumob', absolute: false) }}"><span>{{ $makers ? 'Go behind the scenes with Solumob' : 'Explore the Solumob case' }}</span><flux:icon.arrow-right aria-hidden="true" /></a>
                </div>
                <div class="case-invitation__stack" aria-hidden="true">
                    <img src="{{ $media('recruitment-post') }}" width="940" height="788" alt="" loading="lazy">
                    <img src="{{ $media('hero') }}" width="1200" height="675" alt="" loading="lazy">
                    <img src="{{ $media('volunteer-story') }}" width="940" height="788" alt="" loading="lazy">
                </div>
            </div>
        </aside>
    @else
        <section class="case-feature container" aria-labelledby="case-feature-heading">
            <div class="case-feature__copy">
                <flux:heading level="2" id="case-feature-heading" class="h-display case-feature__title">One day. Work out in the world.</flux:heading>
                <flux:text class="case-feature__meta">Solumob Volontaires · 2019</flux:text>
                <flux:text>A refreshed website, photography, a short film and tools for reaching volunteers. See what four Makers and Solumob created together.</flux:text>
                <x-pill :href="route('case-studies.solumob', absolute: false)">See what we made for Solumob</x-pill>
            </div>
            <a class="case-feature__visual" href="{{ route('case-studies.solumob', absolute: false) }}" tabindex="-1" aria-hidden="true">
                <img src="{{ route('case-studies.solumob.media', 'hero', false) }}" width="1200" height="675" alt="" loading="lazy">
            </a>
        </section>
    @endif
@endif
