<?php

namespace Tests\Feature;

use App\Content\Homepage;
use App\Mail\ApplicationReceived;
use App\Support\ApplicationConfirmation;
use App\Support\Audiences;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** One source for the "what happens next" text: the page and the receipt mail must say the same thing. */
class ApplicationConfirmationTest extends TestCase
{
    private const TEAM = 'Team Make a Mark Brussels (Gwen & Piet & Bernard & Frederik)';

    public static function audiences(): array
    {
        return [
            'makers' => ['makers', 'Thank you! Your Maker application has been saved for the 2027 edition.', [
                'Depending on the needs of the projects and the required skills, we will make a selection of Makers. Expect to hear from us by 5 February 2027. Applying does not guarantee a place. Looking forward to meeting you!',
            ], self::TEAM],
            'organisations' => ['organisations', 'Thank you! Your Organisation application has been saved for the 2027 edition.', [
                'Based on your needs and the available expertise, we will make a selection of 10 organisations. Expect to hear from us by 5 February 2027. Looking forward to meeting you!',
            ], self::TEAM],
            'volunteers' => ['volunteers', 'Thank you! Your volunteer application has been saved for the 2027 edition.', [
                'We will review your work and availability as part of selection. Applying does not guarantee a place. Expect to hear from us by 5 February 2027.',
            ], null],
        ];
    }

    #[DataProvider('audiences')]
    public function test_each_audience_has_its_own_text(string $slug, string $saved, array $next, ?string $signoff): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        $homepage = app(Homepage::class);
        $confirmation = ApplicationConfirmation::for(Audiences::find($slug), $homepage->editionForYear(2027), $homepage->site());

        $this->assertSame($saved, $confirmation->saved);
        $this->assertSame($next, $confirmation->next);
        $this->assertSame($signoff, $confirmation->signoff);
        $this->assertSame('makeamarkbxl@gmail.com', $confirmation->email);
        $this->assertSame('Gwen', $confirmation->phoneContact);
        $this->assertSame('0468 111 978', $confirmation->phone);
    }

    #[DataProvider('audiences')]
    public function test_the_receipt_mail_carries_the_same_text(string $slug, string $saved, array $next, ?string $signoff): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        $text = html_entity_decode(strip_tags((new ApplicationReceived('Sam Example', $slug, 2027))->render()), ENT_QUOTES);
        $text = preg_replace('/\s+/', ' ', $text);

        $this->assertStringContainsString($saved, $text);
        foreach ($next as $paragraph) {
            $this->assertStringContainsString($paragraph, $text);
        }
        $this->assertStringContainsString($signoff ?? 'The Make a Mark Brussels team', $text);
        $this->assertStringContainsString('Questions? Email makeamarkbxl@gmail.com or call Gwen 0468 111 978', $text);
    }

    public function test_the_volunteer_text_says_applying_does_not_guarantee_a_place_once(): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        $html = (new ApplicationReceived('Vera', 'volunteers', 2027))->render();

        $this->assertSame(1, substr_count($html, 'Applying does not guarantee a place.'));
    }

    public function test_the_organisation_count_is_an_edition_setting_on_page_and_mail(): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        $this->app->instance(Homepage::class, new class extends Homepage
        {
            public function editionForYear(int $year): array
            {
                return [...parent::editionForYear($year), 'organisationCount' => 12];
            }
        });

        $homepage = app(Homepage::class);
        $confirmation = ApplicationConfirmation::for(Audiences::find('organisations'), $homepage->editionForYear(2027), $homepage->site());

        $this->assertStringContainsString('a selection of 12 organisations.', $confirmation->next[0]);
        $this->assertStringContainsString('a selection of 12 organisations.', (new ApplicationReceived('Org', 'organisations', 2027))->render());
    }

    public function test_the_reply_date_sentence_disappears_after_the_date_on_page_and_mail(): void
    {
        $homepage = app(Homepage::class);
        $this->travelTo('2027-02-06 09:00:00');

        foreach (['makers', 'organisations', 'volunteers'] as $slug) {
            $confirmation = ApplicationConfirmation::for(Audiences::find($slug), $homepage->editionForYear(2027), $homepage->site());
            $this->assertStringNotContainsString('Expect to hear from us', implode(' ', $confirmation->next));
            $this->assertStringNotContainsString('Expect to hear from us', (new ApplicationReceived('X', $slug, 2027))->render());
        }

        $this->travelTo('2027-02-05 22:00:00');
        $this->assertStringContainsString('Expect to hear from us by 5 February 2027.', (new ApplicationReceived('X', 'makers', 2027))->render());
    }

    public function test_the_page_tells_the_story_as_a_sequence(): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        $homepage = app(Homepage::class);
        $steps = fn (string $slug): array => ApplicationConfirmation::for(Audiences::find($slug), $homepage->editionForYear(2027), $homepage->site())->steps;

        $this->assertSame(['applied', 'selection', 'planning', 'day'], array_column($steps('makers'), 'key'));
        $this->assertSame(['applied', 'selection', 'planning', 'day'], array_column($steps('organisations'), 'key'));
        $this->assertSame(['applied', 'selection'], array_column($steps('volunteers'), 'key'));
        $this->assertSame('By 5 Feb', $steps('makers')[1]['when']);
        $this->assertSame('Saturday 13 March 2027', $steps('makers')[3]['title']);

        $this->travelTo('2027-02-06 09:00:00');
        $this->assertSame('Next', $steps('makers')[1]['when']);
    }

    public function test_the_local_preview_shows_the_confirmation_without_a_submission(): void
    {
        foreach (['makers', 'organisations', 'volunteers'] as $slug) {
            $this->withoutVite()->get('/tools/confirmation/'.$slug)->assertOk()
                ->assertSee('Application received')
                ->assertSee('What happens next')
                ->assertSee('A receipt email has been sent');
        }

        $this->withoutVite()->get('/tools/confirmation/makers?mail=0')->assertSee('No receipt email has been sent');
    }
}
