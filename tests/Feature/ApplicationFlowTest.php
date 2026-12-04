<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationFlowTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SubmitsApplicationForms;

    public function test_invalid_applications_return_to_the_inline_form_with_answers_and_errors(): void
    {
        foreach (['makers', 'organisations'] as $audience) {
            $input = ['email' => 'invalid'];

            $input = [...$input, ...$this->formMetadata($audience)];
            $this->withCookie(config('session.cookie'), session()->getId());

            $this->from('/'.$audience)->post('/'.$audience.'/apply', $input)
                ->assertRedirect('/'.$audience.'#application')
                ->assertSessionHasErrors('email')
                ->assertSessionHasInput('email', 'invalid');

            $response = $this->withCookie(config('session.cookie'), session()->getId())
                ->withoutVite()->get('/'.$audience)->assertOk()
                ->assertSee('a look before you send')
                ->assertSee('value="invalid"', false);

            if ($audience === 'makers') {
                $response->assertSee('href="#email"', false)
                    ->assertSee('id="email"', false);
            }
        }

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_successful_applications_are_saved_and_confirmed_on_the_information_page(): void
    {
        $this->travelTo('2027-01-20 12:00:00');
        config(['mail.default' => 'log']);

        $applications = [
            'makers' => [
                'name' => 'Test Maker', 'email' => 'maker@example.com',
                'motivation' => 'Contribute to a local project.', 'portfolio' => 'https://example.com/work',
                'phone' => '0470 12 34 56', 'postal_code' => '1000', 'municipality' => 'Brussels', 'main_skills' => ['graphic-design'], 'date_confirmed' => '1',
                'work_experience' => 'less-than-2-years', 'meeting_slots' => ['1830-1930'], 'full_commitment' => '1',
            ],
            'organisations' => [
                'organisation_name' => 'Test Organisation', 'email' => 'organisation@example.com',
                'youth_brussels_eligibility' => '1', 'mission' => 'Support local youth.',
                'challenge_areas' => ['branding'], 'challenge' => 'Improve our communication.', 'contact_name' => 'Test Contact',
                'phone' => '0123456789', 'organisation_languages' => ['French'], 'languages' => ['English'], 'assets_ready' => '1',
                'planning_meeting' => '1', 'feedback_session' => '1', 'evening_presentation' => '1',
            ],
        ];

        foreach ($applications as $audience => $answers) {
            $answers = [...$answers, ...$this->formMetadata($audience)];
            $this->withCookie(config('session.cookie'), session()->getId());

            $this->post('/'.$audience.'/apply', $answers)
                ->assertRedirect('/'.$audience.'#application')
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('applications', ['audience' => $audience, 'email' => $answers['email']]);
            $this->withoutVite()->get('/'.$audience)->assertOk()
                ->assertSee('Application received')
                ->assertSee('Expect to hear from us by 5 February 2027.')
                ->assertSee($audience === 'makers' ? 'Thank you! Your Maker application has been saved for the 2027 edition.' : 'Thank you! Your Organisation application has been saved for the 2027 edition.')
                ->assertSee('Questions? Email')
                ->assertSee('call Gwen')
                ->assertSee('0468 111 978')
                ->assertDontSee('class="application-form"', false);
            $this->get('/'.$audience)->assertSee('class="application-form"', false);
        }
    }
}
