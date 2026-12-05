<?php

namespace Tests\Feature;

use Tests\TestCase;

class EditionWebsiteTest extends TestCase
{
    public function test_homepage_introduces_the_current_edition_and_both_applicant_journeys(): void
    {
        $response = $this->withoutVite()->get('/');

        $response->assertOk()
            ->assertSee('Make a Mark Brussels')
            ->assertSee('13 March 2027')
            ->assertSee('datetime="2027-03-13"', false)
            ->assertSee('/og-2027.png?v=20270313')
            ->assertDontSee('27 March 2027')
            ->assertSee('For Makers')
            ->assertSee('Social organisations,')
            ->assertSee('organisations that support young people in Brussels')
            ->assertSee('<a href="https://impacthouse.be/">Impact House</a>', false)
            ->assertSee('alt="Impact House"', false)
            ->assertSee('href="https://www.beursschouwburg.be/"', false)
            ->assertSeeInOrder(['Hosted by', 'Daytime venue', 'Evening venue'])
            ->assertDontSee('Venue to be confirmed')
            ->assertSee('href="/makers"', false)
            ->assertSee('href="/organisations"', false)
            ->assertDontSee('How it works')
            ->assertDontSee('application details are still being prepared')
            ->assertDontSee('/tools/messaging');
        $response->assertSee('aria-label="Apply now. Explore ways to take part."', false);
        $this->assertNull($response->headers->get('X-Robots-Tag'));

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_homepage_lists_gwens_role_as_co_founder_and_organiser(): void
    {
        $this->withoutVite()->get('/')->assertOk()
            ->assertSee('Co-founder and organiser, interior architect and creative activist.')
            ->assertDontSee('>Interior architect and creative activist.<', false);
    }

    public function test_edition_card_carries_the_flower_as_a_sized_decorative_responsive_image(): void
    {
        $html = $this->withoutVite()->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'flower-ines.640.webp 640w'));
        $this->assertMatchesRegularExpression('/<img class="distilled-edition__flower"[^>]*srcset="\/images\/flower-ines\.320\.webp 320w, \/images\/flower-ines\.640\.webp 640w"[^>]*alt=""[^>]*width="640" height="765"/', $html);
        $this->assertStringContainsString('id="edition" class="section-block block--white edition-expand"', $html);
        $this->assertFileExists(public_path('images/flower-ines.320.webp'));
        $this->assertFileExists(public_path('images/flower-ines.640.webp'));
    }

    public function test_audience_pages_explain_each_groups_commitment_and_include_their_application(): void
    {
        $this->withoutVite()->get('/makers')->assertOk()
            ->assertSee('Use your creative skills to make a difference.')
            ->assertSee('What you commit to')
            ->assertSee('planning meeting beforehand')
            ->assertSee('Contribute a full day pro-bono')
            ->assertSee('href="/#about"', false)
            ->assertSee('href="#application"', false)
            ->assertSee('name="portfolio"', false)
            ->assertSee('Send Maker application')
            ->assertDontSee('week of 15–19 February 2027 (after 18:00)')
            ->assertDontSee('Application details will be published here when they are ready');

        $this->withoutVite()->get('/organisations')->assertOk()
            ->assertSee('Get a Maker team to bring a long-waiting project to life.')
            ->assertSee('Taking part is free.')
            ->assertSee('Prepare your brief and materials')
            ->assertSee('href="#application"', false)
            ->assertSee('name="challenge"', false)
            ->assertSee('Send organisation application')
            ->assertSee('between 18:30 and 21:00')
            ->assertDontSee('week of 15–19 February 2027 (after 18:00)')
            ->assertDontSee('Application details will be published here when they are ready');
    }

    public function test_the_application_deadline_renders_only_when_the_edition_sets_one(): void
    {
        $withDeadline = ['deadline' => new \DateTimeImmutable('2027-01-31')];

        $this->blade('<x-application-deadline :edition="$edition" />', ['edition' => $withDeadline])
            ->assertSee('Apply by')
            ->assertSee('<time datetime="2027-01-31">31 January 2027</time>', false);
        $this->blade('<x-application-deadline :edition="$edition" />', ['edition' => ['deadline' => null]])->assertDontSee('Apply by');

        foreach (['/', '/makers', '/organisations'] as $path) {
            $this->withoutVite()->get($path)->assertOk()->assertSee('<time datetime="2027-01-24">24 January 2027</time>', false);
        }
    }

    public function test_the_maker_date_confirmation_uses_the_edition_dates(): void
    {
        $this->withoutVite()->get('/makers')->assertOk()->assertSee('I’m available on Saturday 13 March 2027.');
    }

    public function test_maker_is_capitalised_in_rendered_public_pages(): void
    {
        foreach (['/', '/makers', '/organisations', '/volunteers', '/privacy'] as $path) {
            $html = $this->withoutVite()->get($path)->assertOk()->getContent();
            $html = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html);
            preg_match_all('/\b(?:alt|aria-label|title|content|placeholder)="([^"]*)"/i', $html, $attributes);
            $visible = preg_replace('#https?://\S+#', '', html_entity_decode(strip_tags($html).' '.implode(' ', $attributes[1])));

            preg_match('/.{0,40}\bmakers?\b.{0,40}/s', $visible, $found);

            $this->assertSame([], $found, "Lowercase maker word on {$path}");
        }
    }

    public function test_old_application_links_take_applicants_to_the_embedded_form(): void
    {
        $this->get('/makers/apply')->assertRedirect('/makers#application');

        $this->get('/organisations/apply')->assertRedirect('/organisations#application');
    }

    public function test_privacy_notice_names_the_live_email_providers(): void
    {
        $this->withoutVite()->get('/privacy')->assertOk()
            ->assertSee('sends confirmation emails from its Ireland region')
            ->assertDontSee('when email is enabled')
            ->assertSeeText('One.com registers our domain and Cloudflare runs its DNS.')
            ->assertSeeText('Cloudflare forwards your message to our team mailbox at Google (Gmail)')
            ->assertSeeText('Maker, volunteer and organisation applications')
            ->assertSeeText('a volunteer role ends when the next edition opens');
    }

    public function test_privacy_notice_explains_turnstile_signals_and_purpose(): void
    {
        $this->withoutVite()->get('/privacy')->assertOk()
            ->assertSeeText('Cloudflare Turnstile')
            ->assertSeeText('prevent automated spam')
            ->assertSeeText('IP address')
            ->assertSeeText('improve its bot detection')
            ->assertSee('https://www.cloudflare.com/turnstile-privacy-policy/', false);
    }

    public function test_search_engine_endpoints_list_the_public_edition_pages(): void
    {
        $this->get('/sitemap-0.xml')->assertOk()
            ->assertSee('https://letsmakeamark.brussels/makers', false)
            ->assertSee('https://letsmakeamark.brussels/organisations', false)
            ->assertSee('https://letsmakeamark.brussels/volunteers', false);
    }
}
