<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SubmitsApplicationForms;
use Tests\TestCase;

/** Maker and organisation forms follow the 2027 edition dates, in Brussels time; the status is only a brake. */
class ApplicationWindowTest extends TestCase
{
    use RefreshDatabase, SubmitsApplicationForms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withAuthoredEditionStatus('preparing');
        $this->withoutVite();
    }

    public static function audiences(): array
    {
        return ['makers' => ['makers'], 'organisations' => ['organisations']];
    }

    public static function closingStatuses(): array
    {
        return ['closed' => ['closed'], 'selected' => ['selected'], 'done' => ['done']];
    }

    #[DataProvider('audiences')]
    public function test_the_forms_are_closed_one_second_before_opening(string $audience): void
    {
        $this->atBrussels('2026-12-05 08:59:59');

        $this->get('/'.$audience)->assertOk()
            ->assertSee('Applications open soon')
            ->assertSee('5 December 2026 at 09:00')
            ->assertDontSee('Start your application')
            ->assertSee('Apply by');
        $this->get('/')->assertOk()->assertSee('Applications open soon')->assertSee('Apply by')->assertDontSee('Apply now.');
    }

    #[DataProvider('audiences')]
    public function test_the_forms_open_at_nine_in_brussels(string $audience): void
    {
        $this->atBrussels('2026-12-05 09:00:00');

        $this->get('/'.$audience)->assertOk()
            ->assertSee('Start your application')
            ->assertSee('Apply by')
            ->assertSee('24 January 2027')
            ->assertDontSee('Applications open soon');
        $this->get('/')->assertOk()->assertSee('Apply now.')->assertSee('Apply by');
    }

    public function test_the_last_second_of_the_deadline_day_is_open_and_the_next_second_is_closed(): void
    {
        $this->atBrussels('2027-01-24 23:59:59');
        $this->get('/makers')->assertOk()->assertSee('Start your application')->assertSee('Apply by');

        $this->atBrussels('2027-01-25 00:00:00');
        $this->get('/makers')->assertOk()
            ->assertDontSee('Start your application')
            ->assertDontSee('Apply by')
            ->assertSee('Applications are closed for 2027');
        $this->get('/')->assertOk()->assertSee('Applications are closed for 2027')->assertDontSee('Apply by');
    }

    #[DataProvider('closingStatuses')]
    public function test_a_closing_status_keeps_the_forms_closed_inside_the_window(string $status): void
    {
        $this->atBrussels('2027-01-10 12:00:00');
        $answers = $this->validApplication('makers');
        $this->withAuthoredEditionStatus($status);

        $this->get('/makers')->assertOk()->assertDontSee('Start your application');
        $this->get('/organisations')->assertOk()->assertDontSee('Start your application');
        $this->post('/makers/apply', $answers)->assertSessionHasErrors('submission');
        $this->assertDatabaseCount('applications', 0);
    }

    #[DataProvider('audiences')]
    public function test_the_server_refuses_a_post_before_opening_and_after_the_deadline(string $audience): void
    {
        // The form is only rendered, and so only issues its tokens, while it is open.
        $this->atBrussels('2026-12-10 12:00:00');
        $answers = $this->validApplication($audience);

        $this->atBrussels('2026-12-05 08:59:59');
        $this->post('/'.$audience.'/apply', $answers)
            ->assertRedirect('/'.$audience.'#application')
            ->assertSessionHasErrors(['submission' => 'Applications aren’t open yet, so your application has not been sent. Contact the organising team if you need help.']);

        $this->atBrussels('2027-01-25 00:00:00');
        $this->post('/'.$audience.'/apply', $answers)
            ->assertRedirect('/'.$audience.'#application')
            ->assertSessionHasErrors(['submission' => 'The deadline of 24 January 2027 has passed, so your application has not been sent. Contact the organising team if you need help.']);

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_the_server_accepts_a_post_at_opening(): void
    {
        $this->atBrussels('2026-12-05 09:00:00');

        $this->post('/makers/apply', $this->validApplication('makers'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_volunteers_ignore_the_maker_window(): void
    {
        foreach (['2026-12-05 07:00:00', '2027-01-25 12:00:00'] as $moment) {
            $this->atBrussels($moment);
            $this->get('/volunteers')->assertOk()->assertSee('Send volunteer application');
        }
    }

    public function test_an_admin_can_still_preview_a_form_that_is_closed_by_date(): void
    {
        $this->atBrussels('2026-12-04 12:00:00');
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/makers')->assertOk()->assertSee('Send Maker application');
    }
}
