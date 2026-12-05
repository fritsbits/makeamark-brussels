<x-layouts.app :site="$site" :public-typography="true">
    @include('sections.nav')
    <main id="main" class="distilled" tabindex="-1">
        <section id="top" class="hero container hero--edition">
            <div class="hero__copy">
                <flux:heading level="1" class="h-display hero__headline">
                    @foreach (preg_split('/(?<=\.)\s+/', $site['hero']['headline']) as $line)
                        <span class="hero__headline-line">{{ $line }}</span>
                    @endforeach
                </flux:heading>
                <flux:text class="hero__intro distilled__lead">{{ $site['hero']['intro'] }}</flux:text>
            </div>
            <figure class="hero__visual">
                <div class="hero__photos">
                    @foreach ($site['hero']['photos'] as $photo)
                        <div class="hero__photo">
                            <x-photo-reveal :file="$photo['file']" :widths="[480, 960]" :default-width="480" :alt="$photo['alt']" sizes="(max-width: 860px) 90vw, 42vw" width="1000" :height="$loop->first ? 636 : 486" loading="eager" />
                        </div>
                    @endforeach
                </div>
            </figure>
            <a class="hero__status" href="#take-part" aria-label="{{ $edition['status'] === 'open' ? 'Apply now. Explore ways to take part.' : $edition['pill']['label'].'. Explore ways to take part.' }}">
                @if ($edition['status'] === 'open')
                    <span class="hero__status-art" aria-hidden="true"></span>
                @else
                    <span class="hero__status-label"><span class="status-dot" aria-hidden="true"></span>{{ $edition['pill']['label'] }}</span>
                @endif
            </a>
        </section>


        <section id="take-part" class="audience-pair container" aria-label="Take part">
            <article class="audience-panel">
                <flux:heading level="2" class="h-display">Makers,</flux:heading>
                <flux:text>Give your creative skills to a local project and meet other Makers.</flux:text>
                <x-pill href="/makers">Maker details</x-pill>
            </article>
            <article class="audience-panel">
                <flux:heading level="2" class="h-display">Social organisations,</flux:heading>
                <flux:text>Work with a Maker team on one communication, design or digital challenge.</flux:text>
                <x-pill href="/organisations">Organisation details</x-pill>
            </article>
            <article class="audience-panel audience-panel--wide">
                <flux:heading level="2" class="h-display">Volunteers,</flux:heading>
                <flux:text>Photograph, film or post the day, and take home work you'll want to show.</flux:text>
                <x-pill href="/volunteers">Volunteer details</x-pill>
            </article>
        </section>

        <section id="edition" class="section-block block--white edition-expand" x-data="editionExpand" aria-labelledby="edition-heading">
            <div class="container distilled-edition">
                <flux:heading level="2" class="h-display distilled__heading distilled-edition__title" id="edition-heading">The 2027 <br>edition</flux:heading>
                <x-edition-date class="distilled-edition__date" :date="$edition['startDate']" />
                <div class="distilled-edition__body">
                    <div class="edition__body distilled__lead">{!! $edition['html'] !!}</div>
                    @if ($edition['status'] !== 'open')
                        <flux:text>{{ $edition['pill']['label'] }}</flux:text>
                    @else
                        <div class="distilled-edition__apply">
                            <x-pill href="/makers#application" :solid="true">As a Maker</x-pill>
                            <x-pill href="/organisations#application" :solid="true">As an organisation</x-pill>
                        </div>
                    @endif
                    <x-application-deadline :edition="$edition" class="edition__deadline" />
                </div>
                <img class="distilled-edition__flower" src="/images/flower-ines.640.webp" srcset="/images/flower-ines.320.webp 320w, /images/flower-ines.640.webp 640w" sizes="(max-width: 900px) 200px, 240px" alt="" width="640" height="765" loading="lazy" decoding="async">
                @if (! empty($site['partners']))
                    <div class="edition-partners">
                        <p class="edition-partners__label">Hosted by</p>
                        <ul class="edition-partners__list" role="list">
                            @foreach ($site['partners'] as $partner)
                                <li>
                                    <a class="partners__link" href="{{ $partner['url'] }}" target="_blank" rel="noopener">
                                        <img @class(['partners__logo', 'partners__logo--wide' => $partner['width'] / $partner['height'] > 4]) src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" width="{{ $partner['width'] }}" height="{{ $partner['height'] }}" loading="lazy" decoding="async">
                                    </a>
                                    <span class="edition-partners__role">{{ $partner['role'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>

        <section class="container distilled-evidence" aria-labelledby="evidence-heading">
            <flux:heading level="2" class="h-display distilled__heading" id="evidence-heading">A feel for the day.</flux:heading>
            <div class="distilled-evidence__stage" x-data="scrollPhoto">
                <div class="day-carousel" x-data="dayCarousel" role="region" aria-roledescription="carousel" aria-label="Photos from the day"
                    @keydown.right.prevent="go(1)" @keydown.left.prevent="go(-1)" @keydown.home.prevent="show(0)" @keydown.end.prevent="show(total - 1)">
                    <div class="day-carousel__viewport">
                    <div class="distilled-evidence__photo">
                        <div class="day-carousel__track" id="day-photos" x-ref="track" @scroll.debounce.100ms="sync()" tabindex="0" aria-label="Day photos, scroll to explore">
                            @foreach ($edition['gallery'] ?? [['file' => $edition['photo'], 'alt' => $edition['photoAlt']]] as $photo)
                                <div class="day-carousel__slide" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}">
                            <x-photo-reveal :file="$photo['file']" :widths="[440, 880, 1200]" sizes="(max-width: 1360px) 94vw, 1280px" :alt="$photo['alt']" :label="'photo from the day, '.$loop->iteration.' of '.$loop->count" width="440" :height="$edition['photoHeight']" loading="lazy" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <flux:button class="day-carousel__arrow day-carousel__arrow--prev" variant="ghost" square icon="arrow-left" aria-label="Previous photo" aria-controls="day-photos" x-cloak @click="go(-1)" ::disabled="current === 0" />
                    <flux:button class="day-carousel__arrow day-carousel__arrow--next" variant="ghost" square icon="arrow-right" aria-label="Next photo" aria-controls="day-photos" x-cloak ::class="{ 'is-armed': armed }" @click="go(1)" ::disabled="current === total - 1" />
                    </div>
                    <flux:text class="distilled-evidence__caption">Photos from past editions of Make a Mark.</flux:text>
                </div>
            </div>
            <div class="distilled-evidence__links">
                    <flux:text><a class="evidence-resource" href="https://www.bruzz.be/samenleving/creatieve-marathon-make-mark-maakt-brussel-opnieuw-een-beetje-beter-2023-03-19" target="_blank" rel="noopener"><span>Watch the BRUZZ report from the 2023 edition</span><flux:icon.arrow-up-right class="evidence-resource__icon" aria-hidden="true" /></a></flux:text>
                    <flux:text><a class="evidence-resource" href="{{ $site['instagramUrl'] }}" target="_blank" rel="noopener"><span>More from past editions on Instagram</span><flux:icon.arrow-up-right class="evidence-resource__icon" aria-hidden="true" /></a></flux:text>
            </div>
        </section>

        <x-case-study-invitation />

        @include('sections.organisations')

        <section id="about" class="organisers container">
            <div class="organisers__text">
                <flux:heading level="2" class="h-display about__heading">The people behind Make a Mark</flux:heading>
                <flux:text class="organisers__intro">{{ $site['about']['intro'] }}</flux:text>
                <x-pill :href="'mailto:'.$site['email']">Contact us</x-pill>
            </div>
            <ul class="organisers__prints" role="list">
                @foreach ($site['about']['organisers'] as $person)
                    <li class="organisers__print">
                        <a href="{{ $person['url'] }}" rel="noopener" target="_blank">
                            <img src="/images/{{ $person['photo'] }}.480.webp" srcset="/images/{{ $person['photo'] }}.240.webp 240w, /images/{{ $person['photo'] }}.480.webp 480w" sizes="(max-width: 860px) 42vw, 240px" alt="" width="480" height="480" loading="lazy" decoding="async">
                            <span class="organisers__name">{{ $person['name'] }}</span>
                            <span class="organisers__role">{{ $person['role'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </main>
    @include('sections.footer')
</x-layouts.app>
