<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Support\ApplicationPrint;
use App\Support\ChallengeAreas;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrganisationChallengeAreasTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SubmitsApplicationForms;

    public function test_the_catalogue_lists_gwens_areas_with_digital_concept_and_other_last(): void
    {
        $this->assertSame([
            'Logo design', 'Branding', 'Social media toolkit', 'Microsite or landing page', 'Digital concept', 'Printed materials',
            'Photography', 'Video', 'Campaign', 'Advertising', 'Marketing strategy', 'Activation or out-of-the-box ideas', 'Other',
        ], array_values(ChallengeAreas::options()));
        $this->assertNotContains('Mobile application', ChallengeAreas::options());
    }

    public function test_the_form_asks_for_areas_before_an_optional_tell_us_more(): void
    {
        $xpath = $this->form();

        $group = $xpath->query('//*[@id="challenge_areas"]');
        $this->assertCount(1, $group);
        $this->assertTrue($group->item(0)->hasAttribute('data-required'));
        $this->assertStringContainsString('In which of these areas do you see room for improvement?', $group->item(0)->textContent);

        $boxes = $xpath->query('//ui-checkbox[@name="challenge_areas[]"]');
        $this->assertCount(13, $boxes);
        $this->assertSame(array_keys(ChallengeAreas::options()), array_map(fn ($box) => $box->getAttribute('value'), iterator_to_array($boxes)));
        foreach ($boxes as $box) {
            $this->assertFalse($box->hasAttribute('required'), 'No single area is required on its own.');
        }

        $other = $xpath->query('//input[@name="challenge_other"]');
        $this->assertCount(1, $other);
        $this->assertSame('challenge_areas=other', $other->item(0)->getAttribute('data-when'));
        $this->assertTrue($other->item(0)->hasAttribute('data-required'));
        $this->assertFalse($other->item(0)->hasAttribute('required'), 'Native required would block a form where Other is not chosen.');
        $this->assertSame('255', $other->item(0)->getAttribute('maxlength'));

        $challenge = $xpath->query('//textarea[@name="challenge"]');
        $this->assertFalse($challenge->item(0)->hasAttribute('required'));
        $this->assertStringContainsString('Tell us more', $xpath->query('//*[@id="challenge-label"]')->item(0)->textContent);
        $this->assertStringNotContainsString('*', $xpath->query('//*[@id="challenge-label"]')->item(0)->textContent);

        $order = array_map(fn ($node) => $node->getAttribute('id'), iterator_to_array($xpath->query('//*[@id="challenge_areas" or @id="challenge_other" or @id="challenge"]')));
        $this->assertSame(['challenge_areas', 'challenge_other', 'challenge'], $order);
    }

    public function test_browser_and_server_say_the_same_thing_for_missing_areas_and_other_text(): void
    {
        $xpath = $this->form();

        $this->assertSame('Choose at least one area where you see room for improvement.', $xpath->query('//*[@id="challenge_areas"]')->item(0)->getAttribute('data-msg-required'));
        $this->assertSame('Tell us which other area you mean.', $xpath->query('//input[@name="challenge_other"]')->item(0)->getAttribute('data-msg-required'));

        $this->post('/organisations/apply', $this->answers(['challenge_areas' => []]))
            ->assertSessionHasErrors(['challenge_areas' => 'Choose at least one area where you see room for improvement.']);
    }

    public function test_valid_areas_are_saved_and_the_free_text_is_optional(): void
    {
        config(['mail.default' => 'array']);
        $answers = $this->answers(['challenge_areas' => ['branding', 'video']]);
        unset($answers['challenge']);

        $this->post('/organisations/apply', $answers)->assertSessionHasNoErrors();

        $stored = Application::sole()->answers;
        $this->assertSame(['branding', 'video'], $stored['challenge_areas']);
        $this->assertArrayNotHasKey('challenge_other', $stored);
    }

    public function test_an_empty_tell_us_more_is_accepted(): void
    {
        config(['mail.default' => 'array']);

        $this->post('/organisations/apply', $this->answers(['challenge' => '']))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_every_catalogue_area_can_be_chosen_together(): void
    {
        config(['mail.default' => 'array']);

        $this->post('/organisations/apply', $this->answers(['challenge_areas' => array_keys(ChallengeAreas::options()), 'challenge_other' => 'Podcast']))
            ->assertSessionHasNoErrors();

        $this->assertCount(13, Application::sole()->answers['challenge_areas']);
    }

    public function test_other_requires_a_short_text_and_keeps_it(): void
    {
        config(['mail.default' => 'array']);

        foreach (['', '   '] as $blank) {
            $this->post('/organisations/apply', $this->answers(['challenge_areas' => ['other'], 'challenge_other' => $blank]))
                ->assertSessionHasErrors(['challenge_other' => 'Tell us which other area you mean.']);
        }
        $this->post('/organisations/apply', $this->answers(['challenge_areas' => ['other'], 'challenge_other' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('challenge_other');
        $this->assertDatabaseCount('applications', 0);

        $this->post('/organisations/apply', $this->answers(['challenge_areas' => ['branding', 'other'], 'challenge_other' => 'Podcast series']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Podcast series', Application::sole()->answers['challenge_other']);
    }

    public function test_leftover_other_text_is_dropped_when_other_is_not_chosen(): void
    {
        config(['mail.default' => 'array']);

        $this->post('/organisations/apply', $this->answers(['challenge_areas' => ['branding'], 'challenge_other' => 'Left behind']))
            ->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('challenge_other', Application::sole()->answers);
    }

    public static function malformedAreas(): array
    {
        return [
            'unknown' => [['challenge_areas' => ['mobile-application']], 'challenge_areas.0'],
            'a label instead of a key' => [['challenge_areas' => ['Logo design']], 'challenge_areas.0'],
            'duplicate' => [['challenge_areas' => ['video', 'video']], 'challenge_areas.0'],
            'scalar' => [['challenge_areas' => 'video'], 'challenge_areas'],
            'nested' => [['challenge_areas' => [['video']]], 'challenge_areas.0'],
            'too many' => [['challenge_areas' => [...array_keys(ChallengeAreas::options()), 'video']], 'challenge_areas'],
            'array other text' => [['challenge_areas' => ['other'], 'challenge_other' => ['x']], 'challenge_other'],
        ];
    }

    #[DataProvider('malformedAreas')]
    public function test_malformed_or_unknown_areas_are_rejected_and_the_form_still_renders(array $changes, string $error): void
    {
        $this->post('/organisations/apply', $this->answers($changes))->assertRedirect('/organisations#application')->assertSessionHasErrors($error);
        $this->get('/organisations')->assertOk()->assertSee('a look before you send');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_a_rejected_submission_keeps_the_chosen_areas_and_other_text(): void
    {
        $this->post('/organisations/apply', $this->answers(['challenge_areas' => ['video', 'other'], 'challenge_other' => '', 'email' => 'invalid']))
            ->assertSessionHasErrors(['email', 'challenge_other']);

        $xpath = $this->form();
        $checked = array_map(fn ($box) => $box->getAttribute('value'), iterator_to_array($xpath->query('//ui-checkbox[@name="challenge_areas[]" and @checked]')));
        $this->assertSame(['video', 'other'], $checked);
        $this->assertStringContainsString('Tell us which other area you mean.', $xpath->query('//*[@id="challenge_other-error"]')->item(0)->textContent);
    }

    public function test_the_three_commitments_use_gwens_sentences_with_only_day_and_time_in_bold(): void
    {
        $html = $this->withoutVite()->get('/organisations')->assertOk()->getContent();

        foreach ([
            'We can join a planning meeting in the week of <strong>15-19 February (between 18:30 and 21:00)</strong> to meet and brief the team of Makers before the event.',
            'We can take part in a feedback session at <strong>13:00</strong> during the make-a-thon on <strong>Saturday 13 March 2027</strong>.',
            'We can be present in the evening on <strong>Saturday 13 March 2027</strong> when the teams present their work (<strong>starts at 19:00</strong>).',
        ] as $sentence) {
            $this->assertStringContainsString($sentence, $html);
        }
        $this->assertStringContainsString('We can provide Makers with the information and materials they need to work on our challenge.', $html);
        $this->assertStringNotContainsString('We can join a planning meeting before the event.', $html);
        $this->assertStringNotContainsString('Planning meetings: week of', $html, 'The old planning line would contradict the new sentence.');
    }

    public function test_commitments_stay_required_checkboxes_with_the_same_keys(): void
    {
        $xpath = $this->form();
        foreach (['assets_ready', 'planning_meeting', 'feedback_session', 'evening_presentation'] as $name) {
            $this->assertCount(1, $xpath->query('//ui-checkbox[@name="'.$name.'" and @required]'));
        }
    }

    public function test_the_printable_answers_show_area_labels_and_other_text(): void
    {
        $application = $this->organisation(['challenge_areas' => ['digital-concept', 'other'], 'challenge_other' => 'Podcast series']);

        $rows = collect(ApplicationPrint::answers($application))->pluck('value', 'label');

        $this->assertSame('Digital concept, Other: Podcast series', $rows['Areas for improvement']);
        $this->assertArrayNotHasKey('Other area', $rows->all());
        $this->assertSame('Tell us more here', $rows['Tell us more']);
    }

    public function test_the_team_briefing_lists_the_areas_without_contact_details(): void
    {
        $application = $this->organisation(['challenge_areas' => ['branding', 'other'], 'challenge_other' => 'Podcast series']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => true]));

        $this->withoutVite()->get(route('filament.admin.print.organisation', $application))->assertOk()
            ->assertSee('Areas for improvement')->assertSee('Branding')->assertSee('Other: Podcast series')
            ->assertDontSee('Tell us more here')->assertDontSee('marie@zinneke.example');
    }

    public function test_the_admin_detail_shows_area_labels_and_older_applications_still_render(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $new = $this->organisation(['challenge_areas' => ['logo-design', 'other'], 'challenge_other' => 'Podcast series']);
        $old = $this->organisation([], withAreas: false);

        $this->actingAs($admin)->withoutVite()->get('/admin/organisations/'.$new->id.'/edit')->assertOk()
            ->assertSeeInOrder(['Areas for improvement', 'Logo design, Other: Podcast series', 'Tell us more']);
        $this->withoutVite()->get('/admin/organisations/'.$old->id.'/edit')->assertOk()->assertSee('Tell us more here');
        $this->withoutVite()->get(route('filament.admin.print.organisation', $old))->assertOk()->assertDontSee('Areas for improvement');
        $this->assertNotEmpty(ApplicationPrint::answers($old));
    }

    public function test_labels_keep_old_or_unknown_keys_readable(): void
    {
        $this->assertSame(['Branding', 'mobile-application'], ChallengeAreas::labels(['mobile-application', 'branding']));
        $this->assertSame([], ChallengeAreas::labels(null));
        $this->assertSame(['Other'], ChallengeAreas::labels(['other'], ' '));
    }

    private function organisation(array $answers, bool $withAreas = true): Application
    {
        return Application::create([
            'audience' => 'organisations', 'edition_year' => 2027, 'contact_name' => 'Marie Contact', 'email' => 'marie@zinneke.example',
            'answers' => [
                'organisation_name' => 'Zinneke Youth House', 'challenge' => 'Tell us more here',
                'contact_name' => 'Marie Contact', 'email' => 'marie@zinneke.example', 'phone' => '0470 12 34 56',
                'organisation_languages' => ['French'], 'languages' => ['Dutch'],
                ...($withAreas ? ['challenge_areas' => ['branding']] : []), ...$answers,
            ],
        ]);
    }

    private function answers(array $changes = []): array
    {
        $page = $this->withoutVite()->get('/organisations')->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());

        return array_replace([
            ...$this->formMetadata('organisations', $page),
            'organisation_name' => 'Test Organisation', 'email' => 'organisation@example.com',
            'youth_brussels_eligibility' => '1', 'mission' => 'Support local youth.',
            'challenge_areas' => ['branding'], 'challenge' => 'Improve our communication.',
            'contact_name' => 'Test Contact', 'phone' => '0123456789',
            'organisation_languages' => ['French'], 'languages' => ['English'],
            'assets_ready' => '1', 'planning_meeting' => '1', 'feedback_session' => '1', 'evening_presentation' => '1',
        ], $changes);
    }

    private function form(): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML($this->withoutVite()->get('/organisations')->assertOk()->getContent());

        return new DOMXPath($document);
    }
}
