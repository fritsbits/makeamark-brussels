<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PreviewClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SubmitsApplicationForms;
use Tests\TestCase;

/** Admins can look at the application window at another moment with `?preview_at=`; nothing else changes. */
class PreviewAtTest extends TestCase
{
    use RefreshDatabase, SubmitsApplicationForms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withAuthoredEditionStatus('preparing');
        $this->withoutVite();
        // The real clock: a week before the window opens.
        $this->atBrussels('2026-11-28 12:00:00');
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public static function audiences(): array
    {
        return ['makers' => ['makers'], 'organisations' => ['organisations']];
    }

    #[DataProvider('audiences')]
    public function test_guests_and_non_admins_ignore_the_parameter(string $audience): void
    {
        foreach ([null, User::factory()->create()] as $user) {
            if ($user) {
                $this->actingAs($user);
            }

            $this->get('/'.$audience.'?preview_at=2026-12-05T09:00')->assertOk()
                ->assertSee('Applications open soon')
                ->assertDontSee('Start your application')
                ->assertDontSee('Preview of')
                ->assertDontSee('Leave preview');
            $this->get('/?preview_at=2027-01-25T00:00')->assertOk()->assertDontSee('Preview of')->assertSee('Applications open soon');
        }
    }

    #[DataProvider('audiences')]
    public function test_an_admin_sees_the_form_closed_one_minute_before_opening_and_open_at_nine(string $audience): void
    {
        $this->admin();

        // With a simulated moment the page is exactly what the public sees then: no admin override, only the banner is added.
        $this->get('/'.$audience.'?preview_at=2026-12-05T08:59')->assertOk()
            ->assertSee('Applications open soon')
            ->assertSee('5 December 2026 at 09:00')
            ->assertSee('Apply by')
            ->assertDontSee('Admin preview')
            ->assertDontSee('Start your application')
            ->assertDontSee('class="application-form"', false)
            ->assertSee('Preview of 5 December 2026 at 08:59 Brussels.')
            ->assertSee('Submissions use the real time.')
            ->assertSee('Leave preview');
        $this->get('/?preview_at=2026-12-05T08:59')->assertOk()->assertSee('Applications open soon')->assertDontSee('Apply now.');

        $this->get('/'.$audience.'?preview_at=2026-12-05T09:00')->assertOk()
            ->assertSee('Preview of 5 December 2026 at 09:00 Brussels.')
            ->assertSee('Apply by')
            ->assertSee('24 January 2027')
            ->assertDontSee('Admin preview')
            ->assertSee('Start your application')
            ->assertDontSee('Applications open soon');
        $this->get('/?preview_at=2026-12-05T09:00')->assertOk()->assertSee('Apply now.')->assertSee('Apply by');
    }

    public function test_an_admin_sees_the_closed_state_after_the_deadline_on_the_homepage_and_audience_pages(): void
    {
        $this->admin();

        $this->get('/?preview_at=2027-01-24T23:59:59')->assertOk()->assertSee('Apply by');
        $this->get('/?preview_at=2027-01-25T00:00')->assertOk()
            ->assertSee('Preview of 25 January 2027 at 00:00 Brussels.')
            ->assertSee('Applications are closed for 2027')
            ->assertDontSee('Apply by');
        foreach (['makers', 'organisations'] as $audience) {
            $this->get('/'.$audience.'?preview_at=2027-01-25T00:00')->assertOk()
                ->assertSee('Applications are closed for 2027')
                ->assertDontSee('Admin preview')
                ->assertDontSee('Start your application')
                ->assertDontSee('Apply by');
        }
    }

    public function test_without_preview_at_an_admin_still_gets_the_admin_preview_of_the_closed_form(): void
    {
        $this->admin();

        $this->get('/makers')->assertOk()->assertSee('Admin preview')->assertDontSee('Preview of');
        // An invalid value is ignored, so the normal admin preview applies.
        $this->get('/makers?preview_at=tomorrow')->assertOk()->assertSee('Admin preview')->assertSee('Preview date not understood');
    }

    public function test_the_page_with_a_simulated_moment_is_never_cached(): void
    {
        $this->admin();

        foreach (['/', '/makers'] as $path) {
            $this->assertStringContainsString('no-store', $this->get($path.'?preview_at=2026-12-05T09:00')->headers->get('Cache-Control'));
        }
        $this->assertStringNotContainsString('no-store', (string) $this->get('/')->headers->get('Cache-Control'));
    }

    public function test_a_post_before_the_real_opening_is_refused_even_with_a_preview_active(): void
    {
        // Tokens are only issued while the form is open, so build the answers inside the window.
        $this->atBrussels('2026-12-10 12:00:00');
        $answers = $this->validApplication('makers');
        $this->atBrussels('2026-11-28 12:00:00');

        // A guest cannot use the parameter on the endpoint.
        $this->post('/makers/apply?preview_at=2026-12-10T12:00', $answers)
            ->assertSessionHasErrors(['submission' => 'Applications aren’t open yet, so your application has not been sent. Contact the organising team if you need help.']);
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_the_submission_endpoint_never_reads_the_simulated_clock(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/ApplicationSubmissionController.php'));

        $this->assertStringNotContainsString('PreviewClock', $controller);
        $this->assertStringContainsString('$homepage->data()', $controller);
    }

    #[DataProvider('invalidValues')]
    public function test_an_invalid_value_is_ignored_for_everyone_and_shows_a_notice_to_the_admin(string $value): void
    {
        $this->get('/makers?preview_at='.urlencode($value))->assertOk()->assertSee('Applications open soon')->assertDontSee('Preview date not understood');

        $this->admin();
        $this->get('/makers?preview_at='.urlencode($value))->assertOk()->assertSee('Preview date not understood');
        $this->get('/?preview_at='.urlencode($value))->assertOk()->assertSee('Applications open soon')->assertSee('Preview date not understood');
    }

    public static function invalidValues(): array
    {
        return [
            'text' => ['tomorrow'],
            'empty' => [''],
            'month 13' => ['2026-13-45T09:00'],
            'rolled over day' => ['2026-02-30T09:00'],
            'markup' => ['<script>alert(1)</script>'],
        ];
    }

    public function test_an_array_value_does_not_break_the_page(): void
    {
        $this->admin();

        $this->get('/makers?preview_at[]=x')->assertOk()->assertSee('Preview date not understood');
    }

    public function test_values_are_read_in_brussels_time_in_several_formats(): void
    {
        foreach (['2026-12-05T09:00', '2026-12-05T09:00:00', '2026-12-05 09:00', '2026-12-05'] as $value) {
            $this->assertNotNull(PreviewClock::parse($value), $value);
        }

        $this->assertSame('2026-12-05T08:00:00+00:00', PreviewClock::parse('2026-12-05T09:00')->utc()->toIso8601String());
        $this->assertSame('2026-07-01T07:00:00+00:00', PreviewClock::parse('2026-07-01T09:00')->utc()->toIso8601String());
    }
}
