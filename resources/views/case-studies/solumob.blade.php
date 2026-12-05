<x-layouts.app :site="$site" :page-title="$pageTitle" :page-description="$pageDescription" :public-typography="true" canonical-path="/case-studies/solumob" og-type="article" social-image="/case-studies/solumob/media/hero" social-image-alt="Solumob’s volunteer-focused website design, created at Make a Mark Brussels in 2019." :social-image-height="675">
    @include('sections.nav')
    <main id="main" class="case-study" tabindex="-1">
        <article>
            <header class="case-hero container">
                <div>
                    <a class="back-link" href="/"><flux:icon.arrow-left variant="micro" class="back-link__icon" aria-hidden="true" /><span>Back to the edition</span></a>
                    <flux:heading level="1" class="h-display case-hero__title"><span>One day.</span> <span>Four Makers.</span> <span>More than a slide deck.</span></flux:heading>
                    <flux:text class="case-hero__intro">A refreshed website, photos, a short film and ready-to-use posts. Made in one day to help Solumob find volunteer drivers.</flux:text>
                    <flux:text class="case-meta">Solumob Volontaires · Brussels · 2019</flux:text>
                </div>
                <figure class="case-hero__visual">
                    <div class="case-hero__website"><img src="{{ route('case-studies.solumob.media', 'website-after', false) }}" alt="Solumob’s updated website design, with blue and yellow graphics, original photography and an invitation to volunteer." width="658" height="2500" fetchpriority="high"></div>
                    <img class="case-hero__social" src="{{ route('case-studies.solumob.media', 'volunteer-story', false) }}" alt="A volunteer testimonial design featuring Sabine in the same blue and yellow visual identity." width="940" height="788">
                </figure>
            </header>

            <section class="case-split case-section container" aria-labelledby="challenge">
                <flux:heading level="2" class="h-display case-section__title" id="challenge">More volunteers,<br>more freedom.</flux:heading>
                <div class="case-prose">
                    <flux:text>Solumob Volontaires connects people with reduced mobility to volunteer drivers. A ride to the doctor, the shops or a family visit can make all the difference.</flux:text>
                    <flux:text>But demand was growing faster than the volunteer network. Solumob needed more drivers in Brussels.</flux:text>
                </div>
            </section>

            <section class="case-making" aria-labelledby="making"><div class="container">
                <div class="case-split"><flux:heading level="2" class="h-display case-section__title" id="making">The whole day,<br>on film.</flux:heading><div class="case-prose">
                    <flux:text>Frederik filmed the day as it happened. You see the Makers develop messages, shoot photos with a volunteer driver, edit a film and update the website.</flux:text>
                    <flux:text>Solumob coordinator Cindy Bertijn gave feedback along the way. That evening, she presented the results with the team.</flux:text>
                </div></div>
                <div class="case-video" x-data="{ playing: false }">
                    <div class="case-video__poster" x-show="!playing"><img src="{{ route('case-studies.solumob.media', 'editing', false) }}" alt="Editing the film during the event, from Frederik’s making-of vlog." width="1280" height="720" loading="lazy"><flux:button class="case-video__play" icon="play" @click="playing = true" x-cloak>Play the making-of</flux:button></div>
                    <template x-if="playing"><iframe class="case-video__player" :src="'https://www.youtube-nocookie.com/embed/M6fTa72AHuo?autoplay=1'" title="Solumob at Make a Mark Brussels 2019, behind the scenes by Frederik Vincx" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></template>
                </div>
                <div class="case-making__caption"><a href="https://www.youtube.com/watch?v=M6fTa72AHuo" target="_blank" rel="noopener">Watch the making-of on YouTube <flux:icon.arrow-up-right aria-hidden="true" /></a></div>
            </div></section>

            <section id="made" class="case-made case-section container" aria-labelledby="made-heading">
                <flux:heading level="2" class="h-display case-section__title" id="made-heading">Look what we made.</flux:heading>
                <div class="case-row">
                    <div><flux:heading level="3" class="h-display case-output__title">A website updated on the spot.</flux:heading><flux:text class="case-prose">Rather than stopping at a design proposal, the team worked on Solumob’s live website. By the end of the day, new messaging and visuals were online, with a stronger focus on volunteers.</flux:text></div>
                    <a class="case-browser" href="{{ route('case-studies.solumob.media', 'website-after', false) }}" target="_blank" rel="noopener" aria-label="View the complete updated website image in a new tab"><img src="{{ route('case-studies.solumob.media', 'website-after', false) }}" alt="The updated design puts volunteer recruitment, people’s stories and ways to get involved at the centre." width="658" height="2500" loading="lazy"></a>
                </div>
                <div class="case-row">
                    <div><flux:heading level="3" class="h-display case-output__title">A clearer story, and posts to tell it.</flux:heading><flux:text class="case-prose">The team wrote a communication plan and a tagline about the joy of helping others. They also made a Facebook cover, recruitment posts, testimonial formats and Canva templates, so Solumob could keep posting after the day.</flux:text><p class="case-quote" lang="fr">Votre mobilité, notre bonheur.</p></div>
                    <img src="{{ route('case-studies.solumob.media', 'facebook-cover', false) }}" alt="Solumob’s Facebook page design with a new cover inviting people to join the volunteer team." width="2358" height="1530" loading="lazy">
                </div>
                <div>
                <div class="case-socials">
                    @foreach ([['beneficiary-story', 'A yellow testimonial design about visiting a friend independently.'], ['volunteer-story', 'A blue volunteer testimonial design featuring Sabine.'], ['recruitment-post', 'A recruitment post linking an accessible music festival with the need for volunteer drivers.']] as [$image, $alt])
                        <img src="{{ route('case-studies.solumob.media', $image, false) }}" alt="{{ $alt }}" width="940" height="788" loading="lazy">
                    @endforeach
                </div>
                <flux:text class="case-caption">Selected designs from the final presentation. Testimonials are shown as part of the original design work.</flux:text>
                </div>
            </section>

            <section class="case-split case-section container" aria-labelledby="afterwards">
                <flux:heading level="2" class="h-display case-section__title" id="afterwards">And afterwards?</flux:heading>
                <div class="case-prose">
                    <flux:text>Part of the work was live before the day ended. Solumob later put the team’s 56-second film on its website.</flux:text>
                    <flux:text>The next year, Solumob applied to Make a Mark again and reported very positive feedback on the Makers’ work.</flux:text>
                    <flux:text class="case-caption">Made by Emilie Macarini, Annelies Bruneel, Ellen Daenen and Frederik Vincx, with Cindy Bertijn of Solumob Volontaires and a volunteer driver. Designs from the team’s 2019 presentation. Making-of video and stills by Frederik Vincx.</flux:text>
                </div>
            </section>
            <section class="case-next" aria-labelledby="your-turn"><div class="container"><flux:heading level="2" class="h-display case-section__title" id="your-turn">Your turn?</flux:heading><div class="case-next__paths">
                <div><flux:heading level="3" class="h-display case-output__title">Have a challenge for our Makers?</flux:heading><flux:text>Discover how Make a Mark can help your organisation.</flux:text><x-pill href="/organisations">Explore organisation details</x-pill></div>
                <div><flux:heading level="3" class="h-display case-output__title">Want to put your creative skills to good use?</flux:heading><flux:text>Join us for the next make-a-thon.</flux:text><x-pill href="/makers">Explore Maker details</x-pill></div>
            </div></div></section>
        </article>
    </main>
    @include('sections.footer')
</x-layouts.app>
