<?php

namespace Tests\Feature;

use App\Mail\WeeklyApplicationUpdate;
use App\Models\Application;
use App\Models\User;
use App\Support\WeeklyUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class WeeklyUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->atBrussels('2027-01-11 09:00');
    }

    public function test_figures_follow_brussels_week_boundaries(): void
    {
        $this->received('makers', 'a@example.com', '2026-12-27 23:59:59');
        $this->received('makers', 'b@example.com', '2026-12-28 00:00:00');
        $this->received('makers', 'c@example.com', '2027-01-03 23:59:59');
        $this->received('makers', 'd@example.com', '2027-01-04 00:00:00');
        $this->received('makers', 'e@example.com', '2027-01-10 23:59:59');
        $this->received('makers', 'f@example.com', '2027-01-11 00:00:00');

        $this->assertFigures('makers', new: 2, previous: 2, total: 5);
    }

    public function test_every_status_counts_and_other_editions_and_audiences_do_not(): void
    {
        $this->received('organisations', 'a@example.com', '2027-01-05 12:00', ['status' => 'withdrawn']);
        $this->received('organisations', 'b@example.com', '2027-01-05 12:00', ['status' => 'rejected']);
        $this->received('organisations', 'c@example.com', '2027-01-05 12:00', ['edition_year' => 2026]);
        $this->received('volunteers', 'd@example.com', '2027-01-05 12:00');

        $this->assertFigures('organisations', new: 2, previous: 0, total: 2);
        $this->assertFigures('volunteers', new: 1, previous: 0, total: 1);
        $this->assertFigures('makers', new: 0, previous: 0, total: 0);
    }

    public function test_an_address_counts_once_per_audience_in_the_week_it_first_applied(): void
    {
        $this->received('makers', 'sam@example.com', '2026-12-30 12:00');
        $this->received('makers', 'Sam@Example.com', '2027-01-06 12:00');
        $this->received('volunteers', 'sam@example.com', '2027-01-06 12:00');

        $this->assertFigures('makers', new: 0, previous: 1, total: 1);
        $this->assertFigures('volunteers', new: 1, previous: 0, total: 1);
    }

    public function test_nothing_goes_to_the_admins_while_the_update_is_off(): void
    {
        $this->admin('gwen@example.com');

        $this->artisan('applications:weekly-update')->assertFailed();

        Mail::assertNothingOutgoing();
    }

    public function test_preview_shows_figures_and_recipients_without_sending(): void
    {
        config(['services.weekly_update.enabled' => true]);
        $this->admin('gwen@example.com');

        $this->artisan('applications:weekly-update --preview')
            ->expectsOutputToContain('gwen@example.com')
            ->expectsOutputToContain('Nothing was sent')
            ->assertSuccessful();

        Mail::assertNothingOutgoing();
    }

    public function test_a_test_mail_goes_to_the_given_address_only(): void
    {
        $this->admin('gwen@example.com');

        $this->artisan('applications:weekly-update --test-to=owner@example.com')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(WeeklyApplicationUpdate::class, fn ($mail) => $mail->hasTo('owner@example.com') && ! $mail->hasTo('gwen@example.com'));
    }

    public function test_an_empty_test_address_never_falls_through_to_the_admins(): void
    {
        config(['services.weekly_update.enabled' => true]);
        $this->admin('gwen@example.com');

        $this->artisan('applications:weekly-update --test-to=')->assertFailed();

        Mail::assertNothingOutgoing();
    }

    public function test_active_admins_get_one_mail_per_week(): void
    {
        config(['services.weekly_update.enabled' => true]);
        $this->admin('gwen@example.com');
        $this->admin('former@example.com', ['is_active' => false]);
        User::factory()->create(['email' => 'visitor@example.com']);

        $this->artisan('applications:weekly-update')->assertSuccessful();
        $this->artisan('applications:weekly-update')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(WeeklyApplicationUpdate::class, fn ($mail) => $mail->hasTo('gwen@example.com')
            && ! $mail->hasTo('former@example.com') && ! $mail->hasTo('visitor@example.com'));
    }

    public function test_a_failed_delivery_can_be_retried(): void
    {
        config(['services.weekly_update.enabled' => true]);
        $this->admin('gwen@example.com');
        $real = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Provider down'));

        try {
            $this->artisan('applications:weekly-update')->run();
            $this->fail('The delivery failure should surface.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Provider down', $exception->getMessage());
        }

        Mail::swap($real);
        $this->artisan('applications:weekly-update')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_the_last_update_covers_the_deadline_week(): void
    {
        config(['services.weekly_update.enabled' => true]);
        $this->admin('gwen@example.com');

        $this->atBrussels('2027-01-25 09:00');
        $this->artisan('applications:weekly-update')->assertSuccessful();
        Mail::assertSentCount(1);

        $this->atBrussels('2027-02-01 09:00');
        $this->artisan('applications:weekly-update')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_it_is_scheduled_on_monday_morning_in_brussels_only_when_on(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command ?? '', 'applications:weekly-update'));

        $this->assertNotNull($event);
        $this->assertTrue($event->isDue($this->app));
        $this->assertFalse($event->filtersPass($this->app));

        config(['services.weekly_update.enabled' => true]);
        $this->assertTrue($event->filtersPass($this->app));

        $this->atBrussels('2027-01-12 09:00');
        $this->assertFalse($event->isDue($this->app));
    }

    public function test_the_mail_shows_figures_and_no_applicant_details(): void
    {
        $this->received('makers', 'sam@example.com', '2027-01-06 12:00');

        $mail = new WeeklyApplicationUpdate(WeeklyUpdate::before(now(), 2027));

        $mail->assertHasSubject('Make a Mark applications, 4 January to 10 January 2027');
        $mail->assertSeeInHtml('1 new (previous week 0), 1 in total');
        $mail->assertSeeInHtml(url('/admin'));
        $mail->assertDontSeeInHtml('sam@example.com');
        $mail->assertDontSeeInHtml('Sam Applicant');
    }

    private function assertFigures(string $audience, int $new, int $previous, int $total): void
    {
        $figures = WeeklyUpdate::before(now(), 2027)->figures[$audience];

        $this->assertSame([$new, $previous, $total], [$figures['new'], $figures['previous'], $figures['total']]);
    }

    private function received(string $audience, string $email, string $moment, array $attributes = []): void
    {
        $application = Application::create([
            'audience' => $audience, 'edition_year' => 2027, 'contact_name' => 'Sam Applicant', 'email' => $email, 'answers' => [], ...$attributes,
        ]);
        $application->forceFill(['created_at' => CarbonImmutable::parse($moment, 'Europe/Brussels')->utc()])->saveQuietly();
    }

    private function admin(string $email, array $attributes = []): User
    {
        return User::factory()->create(['email' => $email, 'is_admin' => true, ...$attributes]);
    }
}
