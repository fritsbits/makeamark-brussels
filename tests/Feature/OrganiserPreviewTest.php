<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsApplicationForms;
use Tests\TestCase;

/** Organisers without an admin account open a secret link and see the site as it opens, with working forms. */
class OrganiserPreviewTest extends TestCase
{
    use RefreshDatabase, SubmitsApplicationForms;

    private const TOKEN = 'organiser-preview-token-for-tests';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withAuthoredEditionStatus('preparing');
        $this->withoutVite();
        config(['services.organiser_preview.token' => self::TOKEN, 'mail.default' => 'log']);
        // The real clock: the evening before the window opens.
        $this->atBrussels('2026-12-04 20:00:00');
    }

    public function test_a_wrong_or_unconfigured_token_is_a_not_found_page(): void
    {
        $this->get('/preview/wrong-token-of-enough-length-x')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Organiser preview');

        config(['services.organiser_preview.token' => '']);
        $this->get('/preview/'.self::TOKEN)->assertNotFound();

        config(['services.organiser_preview.token' => 'short']);
        $this->get('/preview/short')->assertNotFound();
    }

    public function test_the_link_shows_every_page_at_the_opening_moment_without_caching(): void
    {
        $this->get('/preview/'.self::TOKEN)->assertRedirect(route('home'))->assertHeader('Referrer-Policy', 'no-referrer');

        $home = $this->get('/')->assertOk()
            ->assertSee('Organiser preview of 5 December 2026 at 09:00 Brussels.')
            ->assertSee('Apply now.')
            ->assertSeeInOrder(['href="/makers#application"', 'As a Maker', 'href="/organisations#application"', 'As an organisation', 'Apply by'], false)
            ->assertSee('Leave preview');
        $this->assertStringContainsString('no-store', $home->headers->get('Cache-Control'));

        foreach (['makers', 'organisations'] as $audience) {
            $page = $this->get('/'.$audience)->assertOk()
                ->assertSee('Organiser preview of 5 December 2026 at 09:00 Brussels.')
                ->assertSee('Start your application')
                ->assertSee('class="application-form"', false)
                ->assertDontSee('Applications open soon')
                ->assertDontSee('Admin preview');
            $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        }
    }

    public function test_an_organiser_can_send_a_form_before_the_opening(): void
    {
        $this->get('/preview/'.self::TOKEN);
        $answers = $this->validApplication('makers');

        $this->post('/makers/apply', $answers)->assertRedirect(route('audience.show', 'makers').'#application');
        $this->assertDatabaseHas('applications', ['audience' => 'makers', 'email' => 'person@example.com']);
    }

    public function test_leaving_restores_the_public_site(): void
    {
        $this->get('/preview/'.self::TOKEN);
        $this->get('/preview/leave')->assertRedirect(route('home'));

        $this->get('/makers')->assertOk()->assertSee('Applications open soon')->assertDontSee('Organiser preview');
    }

    public function test_a_visitor_without_the_link_still_cannot_send_a_form(): void
    {
        $this->atBrussels('2026-12-10 12:00:00');
        $answers = $this->validApplication('makers');
        $this->atBrussels('2026-12-04 20:00:00');

        $this->post('/makers/apply', $answers)
            ->assertSessionHasErrors(['submission' => 'Applications aren’t open yet, so your application has not been sent. Contact the organising team if you need help.']);
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_after_the_real_opening_the_preview_changes_nothing(): void
    {
        $this->get('/preview/'.self::TOKEN);
        $this->atBrussels('2026-12-05 09:00:00');

        $this->get('/makers')->assertOk()->assertSee('Start your application')->assertDontSee('Organiser preview');
    }

    public function test_the_preview_never_reopens_a_closed_edition(): void
    {
        $this->withAuthoredEditionStatus('closed');
        $this->get('/preview/'.self::TOKEN);

        $this->get('/makers')->assertOk()->assertDontSee('Start your application')->assertDontSee('Organiser preview');
    }
}
