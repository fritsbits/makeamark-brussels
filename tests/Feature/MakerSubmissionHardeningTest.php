<?php

namespace Tests\Feature;

use App\Content\Homepage;
use App\Mail\ApplicationReceived;
use App\Models\Application;
use App\Models\User;
use App\Support\WorkExperience;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MakerSubmissionHardeningTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SubmitsApplicationForms;

    public static function malformedAnswers(): array
    {
        return [
            'scalar themes' => [['themes' => 'invalid'], 'themes'],
            'nested themes' => [['themes' => [['nested']]], 'themes.0'],
            'missing postal code' => [['postal_code' => ''], 'postal_code'],
            'array municipality' => [['municipality' => ['Brussels']], 'municipality'],
            'empty main skills' => [['main_skills' => []], 'main_skills'],
            'scalar main skills' => [['main_skills' => 'Graphic design'], 'main_skills'],
            'unknown main skill' => [['main_skills' => ['invented']], 'main_skills.0'],
            'nested backup skill' => [['backup_skills' => [['nested']]], 'backup_skills.0'],
            'missing mobile number' => [['phone' => ''], 'phone'],
            'array mobile number' => [['phone' => ['nested']], 'phone'],
            'overlong mobile number' => [['phone' => str_repeat('1', 81)], 'phone'],
            'array name' => [['name' => ['nested']], 'name'],
            'array motivation' => [['motivation' => ['nested']], 'motivation'],
            'array optional text' => [['referral' => ['nested']], 'referral'],
            'array language' => [['english' => ['nested']], 'english'],
            'duplicate themes' => [['themes' => ['Culture and community building', 'Culture and community building']], 'themes.0'],
            'too many themes' => [['themes' => array_fill(0, 11, 'Culture and community building')], 'themes'],
            'missing work experience' => [['work_experience' => ''], 'work_experience'],
            'unknown work experience' => [['work_experience' => 'wizard'], 'work_experience'],
            'array work experience' => [['work_experience' => ['other']], 'work_experience'],
            'other work experience without text' => [['work_experience' => 'other', 'work_experience_other' => ' '], 'work_experience_other'],
            'overlong other work experience' => [['work_experience' => 'other', 'work_experience_other' => str_repeat('a', 256)], 'work_experience_other'],
            'no meeting slot' => [['meeting_slots' => []], 'meeting_slots'],
            'missing meeting slots' => [['meeting_slots' => null], 'meeting_slots'],
            'scalar meeting slots' => [['meeting_slots' => '1830-1930'], 'meeting_slots'],
            'unknown meeting slot' => [['meeting_slots' => ['0300-0400']], 'meeting_slots.0'],
            'duplicate meeting slot' => [['meeting_slots' => ['1830-1930', '1830-1930']], 'meeting_slots.0'],
        ];
    }

    #[DataProvider('malformedAnswers')]
    public function test_malformed_answers_return_a_renderable_form(array $changes, string $error): void
    {
        $answers = array_replace($this->answers(), $changes);
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasErrors($error);
        $this->get('/makers')->assertOk()->assertSee('a look before you send');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_residence_and_skills_are_saved_with_optional_backup_and_overlap(): void
    {
        $answers = $this->answers();
        $answers['postal_code'] = '00100';
        $answers['municipality'] = 'Helsinki';
        $answers['main_skills'] = ['graphic-design', 'media-offline'];
        $this->post('/makers/apply', [...$answers, 'municipality' => ''])
            ->assertSessionHasErrors('municipality')
            ->assertSessionHasInput('postal_code', '00100')
            ->assertSessionHasInput('main_skills', ['graphic-design', 'media-offline']);
        $this->post('/makers/apply', $answers)->assertSessionHasNoErrors();

        $first = Application::sole();
        $this->assertSame('00100', $first->answers['postal_code']);
        $this->assertSame('Helsinki', $first->answers['municipality']);
        $this->assertSame(['graphic-design', 'media-offline'], $first->main_skills);
        $this->assertSame([], $first->backup_skills);

        $answers = $this->answers();
        $answers['backup_skills'] = ['graphic-design', 'media-online'];
        $this->post('/makers/apply', $answers)->assertSessionHasNoErrors();
        $this->assertSame(['graphic-design', 'media-online'], Application::latest('id')->firstOrFail()->backup_skills);
        $this->assertDatabaseCount('applications', 2);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin/makers/'.$first->id.'/edit')
            ->assertOk()
            ->assertSee('00100')
            ->assertSee('Helsinki')
            ->assertSee('Graphic design, Media offline');
    }

    public static function workExperienceChoices(): array
    {
        return array_map(fn (string $key): array => [$key], WorkExperience::keys());
    }

    #[DataProvider('workExperienceChoices')]
    public function test_every_work_experience_choice_saves_and_other_keeps_its_text(string $choice): void
    {
        $answers = [...$this->answers(), 'work_experience' => $choice, 'work_experience_other' => $choice === 'other' ? 'Retired architect' : 'Ignored text'];
        $this->post('/makers/apply', $answers)->assertSessionHasNoErrors();
        $saved = Application::sole()->answers;
        $this->assertSame($choice, $saved['work_experience']);
        $this->assertSame($choice === 'other' ? 'Retired architect' : null, $saved['work_experience_other'] ?? null);
    }

    public function test_one_or_both_meeting_slots_save(): void
    {
        $this->post('/makers/apply', [...$this->answers(), 'meeting_slots' => ['2000-2100']])->assertSessionHasNoErrors();
        $this->post('/makers/apply', [...$this->answers(), 'meeting_slots' => ['1830-1930', '2000-2100']])->assertSessionHasNoErrors();
        $this->assertSame(['2000-2100'], Application::oldest('id')->firstOrFail()->answers['meeting_slots']);
        $this->assertSame(['1830-1930', '2000-2100'], Application::latest('id')->firstOrFail()->answers['meeting_slots']);
    }

    public function test_the_form_asks_the_new_questions_and_no_longer_the_free_text_one(): void
    {
        $this->withoutVite()->get('/makers')->assertOk()
            ->assertSee('What is your work experience?')
            ->assertSee('Student or no professional experience')
            ->assertSee('More than 20 years')
            ->assertSee('When can you meet for the planning meeting?')
            ->assertSee('What time of day are you available to meet for your pre-event planning meeting during the week of 15–19 February 2027? Choose at least one. We’ll do our best!', false)
            ->assertSee('18:30–19:30')
            ->assertSee('20:00–21:00')
            ->assertDontSee('When could you join a planning meeting before the event?')
            ->assertDontSee('name="meeting_availability"', false)
            ->assertDontSee('Planning meetings: week of');
    }

    public function test_the_open_page_intro_is_shorter_and_the_closed_text_is_unchanged(): void
    {
        $this->withoutVite()->get('/makers')->assertOk()
            ->assertSee('Tell us what you bring. Makers contribute their time voluntarily.')
            ->assertDontSee('when you can take part');
        $this->withEditionStatus('preparing');
        $this->withoutVite()->get('/makers')->assertOk()
            ->assertSee('Selection happens in advance so that teams can be matched around each organisation’s challenge.');
    }

    public function test_the_admin_shows_new_answers_with_labels_and_old_applications_still_render(): void
    {
        $this->post('/makers/apply', [...$this->answers(), 'work_experience' => 'other', 'work_experience_other' => 'Retired architect', 'meeting_slots' => ['1830-1930', '2000-2100']])->assertSessionHasNoErrors();
        $new = Application::sole();
        $old = Application::create([
            'audience' => 'makers', 'edition_year' => 2027, 'contact_name' => 'Earlier Maker', 'email' => 'earlier@example.com',
            'answers' => ['name' => 'Earlier Maker', 'email' => 'earlier@example.com', 'meeting_availability' => 'Weekday evenings after eight'],
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/admin/makers/'.$new->id.'/edit')->assertOk()
            ->assertSee('Work experience')->assertSee('Other')->assertSee('Retired architect')
            ->assertSee('Planning meeting slots')->assertSee('18:30–19:30, 20:00–21:00');
        $this->get('/admin/makers/'.$old->id.'/edit')->assertOk()
            ->assertSee('Planning meeting availability (free text, earlier form)')->assertSee('Weekday evenings after eight');
    }

    public function test_replaying_a_form_saves_and_sends_its_receipt_once(): void
    {
        Mail::fake();
        config(['mail.default' => 'resend', 'services.resend.key' => 'fixture', 'mail.from.address' => 'team@example.com']);
        $answers = $this->answers();
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application');
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application');
        $this->assertDatabaseCount('applications', 1);
        Mail::assertSent(ApplicationReceived::class, 1);
        $this->get('/makers')->assertOk()->assertSee('Application received')->assertSee('A receipt email has been sent');
    }

    public function test_maker_forms_issued_before_shared_form_extraction_keep_their_replay_identity(): void
    {
        Mail::fake();
        $answers = $this->answers();
        $secret = session('maker_submission_secret');
        $nonce = str_repeat('a', 32);
        $answers['_submission_token'] = $nonce.'.'.hash_hmac('sha256', $nonce, $secret);
        $year = app(Homepage::class)->data()['edition']['year'];
        $application = Application::create([
            'audience' => 'makers', 'edition_year' => $year,
            'contact_name' => 'Original Maker', 'email' => 'original@example.com', 'answers' => [],
            'submission_key' => hash_hmac('sha256', $year.':'.$answers['_submission_token'], $secret),
        ]);
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('applications', 1);
        $this->assertSame('original@example.com', $application->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_all_ten_distinct_themes_can_be_submitted(): void
    {
        $answers = $this->answers();
        $answers['themes'] = [
            'Poverty reduction and social security', 'Culture and community building',
            'Health and well-being', 'Housing and living conditions', 'Local economy and employment',
            'Environment and sustainability', 'Education and learning',
            'Social inclusion and diversity', 'Sports and recreation', 'Refugee and migrant support',
        ];
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasNoErrors();
        $this->assertSame($answers['themes'], Application::sole()->answers['themes']);
    }

    public function test_separate_tabs_allow_separate_applications_with_the_same_email(): void
    {
        $first = $this->answers();
        $second = $this->answers();
        $this->post('/makers/apply', $first)->assertSessionHasNoErrors();
        $this->post('/makers/apply', $second)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('applications', 2);
    }

    public function test_missing_or_another_sessions_token_cannot_create_an_application(): void
    {
        $answers = $this->answers();
        unset($answers['_submission_token']);
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasErrors('submission');
        $this->assertDatabaseCount('applications', 0);

        $answers = $this->answers();
        $this->withSession(['maker_submission_secret' => str_repeat('z', 64)]);
        session()->save();
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasErrors('submission');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_organisation_navigation_does_not_consume_a_maker_confirmation(): void
    {
        $this->post('/makers/apply', $this->answers())->assertSessionHasNoErrors();
        $this->get('/organisations')->assertOk()->assertDontSee('Application received')->assertSee('class="application-form"', false);
        $this->get('/makers')->assertOk()->assertSee('Application received');
        $this->get('/makers')->assertOk()->assertSee('class="application-form"', false);
    }

    public function test_rate_limit_returns_safe_answers_and_an_actionable_message(): void
    {
        $answers = $this->answers();
        $answers['email'] = 'invalid';
        foreach (range(1, 5) as $attempt) {
            $this->post('/makers/apply', $answers)->assertRedirect('/makers#application');
        }
        $answers['name'] = 'Latest draft';
        $answers['extra_secret'] = 'do not flash';
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')
            ->assertSessionHasErrors('submission')->assertSessionHasInput('name', 'Latest draft')
            ->assertSessionMissing('_old_input.extra_secret')->assertHeader('Retry-After');
        $this->get('/makers')->assertOk()->assertSee('wait')->assertSee('Latest draft');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_expired_csrf_recovers_a_safe_draft_but_never_submits_it(): void
    {
        $answers = $this->answers();
        $answers['_token'] = 'expired';
        $answers['name'] = ['malformed'];
        session()->forget(['maker_submission_secret', '_token']);
        session()->save();
        app()->instance('env', 'production');
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')
            ->assertSessionHasErrors('submission')->assertSessionHasInput('name', '')
            ->assertSessionHasInput('motivation', 'Contribute to a local project.');
        $page = $this->get('/makers')->assertOk()->assertSee('expired');
        $this->assertDatabaseCount('applications', 0);
        $freshToken = $page->viewData('submissionToken');
        $this->assertNotSame($answers['_submission_token'], $freshToken);
        $answers = array_replace($answers, $this->formMetadata('makers', $page));
        $answers['_token'] = csrf_token();
        $answers['name'] = 'Recovered Maker';
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('applications', ['contact_name' => 'Recovered Maker']);
        app()->instance('env', 'testing');
    }

    public function test_closed_edition_explains_the_rejection_without_saving(): void
    {
        $answers = $this->answers();
        $this->withEditionStatus('closed');
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')
            ->assertSessionHasErrors('submission')->assertSessionHasInput('name', 'Test Maker');
        $this->assertDatabaseCount('applications', 0);
        $this->post('/organisations/apply', [])->assertRedirect('/organisations#application')->assertSessionHasErrors('submission');
    }

    public function test_preparing_edition_says_applications_are_not_open_yet(): void
    {
        $answers = $this->answers();
        $this->withEditionStatus('preparing');
        $this->post('/makers/apply', $answers)->assertRedirect('/makers#application')
            ->assertSessionHasErrors(['submission' => 'Applications aren’t open yet, so your application has not been sent. Contact the organising team if you need help.']);
        $this->assertDatabaseCount('applications', 0);
        $this->followRedirects($this->post('/makers/apply', $answers))
            ->assertSee('Applications aren’t open yet', false)
            ->assertSee('Applications open soon')
            ->assertSee('Follow us on Instagram')
            ->assertDontSee('Send Maker application');
    }

    public function test_unique_submission_key_is_enforced_by_the_database(): void
    {
        $this->post('/makers/apply', $this->answers())->assertSessionHasNoErrors();
        $application = Application::firstOrFail();
        $this->assertNotEmpty($application->submission_key);
        $this->expectException(UniqueConstraintViolationException::class);
        $application->replicate()->save();
    }

    private function answers(): array
    {
        $page = $this->withoutVite()->get('/makers')->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());

        return [
            ...$this->formMetadata('makers', $page),
            'name' => 'Test Maker', 'email' => 'maker@example.com',
            'motivation' => 'Contribute to a local project.', 'portfolio' => 'https://example.com/work',
            'phone' => '0470 12 34 56', 'postal_code' => '1000', 'municipality' => 'Brussels', 'main_skills' => ['graphic-design'], 'date_confirmed' => '1',
            'work_experience' => 'less-than-2-years', 'meeting_slots' => ['1830-1930'], 'full_commitment' => '1',
        ];
    }
}
