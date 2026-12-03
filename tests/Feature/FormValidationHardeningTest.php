<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Support\ApplicationForm;
use App\Support\Audiences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormValidationHardeningTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SubmitsApplicationForms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withEditionStatus('open');
        $this->travelTo('2027-01-20 12:00:00');
    }

    public static function audiences(): array
    {
        return [['makers'], ['organisations'], ['volunteers']];
    }

    #[DataProvider('audiences')]
    public function test_every_user_facing_rule_has_a_custom_message(string $audience): void
    {
        $definition = Audiences::find($audience);
        $input = ['roles' => ['social_media']];

        foreach ($definition->rules($input) as $field => $rules) {
            foreach ((array) $rules as $rule) {
                $name = is_string($rule) ? strtolower(explode(':', $rule)[0]) : null;
                if (in_array($name, ['required', 'accepted', 'email', 'url', 'regex'], true)) {
                    $this->assertNotNull($definition->message($field, $name), "{$audience}: {$field}.{$name} has no custom message.");
                }
            }
        }
    }

    #[DataProvider('audiences')]
    public function test_an_empty_submission_never_shows_laravel_default_wording(string $audience): void
    {
        $definition = Audiences::find($audience);
        $input = ['roles' => ['social_media'], 'languages' => []];
        $validator = Validator::make($input, $definition->rules($input), $definition->messages, $definition->attributes);

        $this->assertTrue($validator->fails());
        foreach ($validator->errors()->all() as $message) {
            $this->assertDoesNotMatchRegularExpression('/\bfield\b|must be accepted|:attribute/i', $message);
        }
    }

    #[DataProvider('audiences')]
    public function test_phone_needs_at_least_eight_digits_in_any_format(string $audience): void
    {
        $definition = Audiences::find($audience);
        $passes = fn (string $phone) => ! Validator::make(['phone' => $phone], ['phone' => $definition->rules(['roles' => []])['phone']], $definition->messages)->fails();

        foreach (['0470 12 34 56', '+32 470 12 34 56', '(02) 123.45.67', '0470000000'] as $phone) {
            $this->assertTrue($passes($phone), $phone);
        }
        foreach (['x', '0470', '+32 47', 'call me'] as $phone) {
            $this->assertFalse($passes($phone), $phone);
        }
    }

    public function test_bare_domains_get_https_and_other_text_stays_as_typed(): void
    {
        $this->assertSame('https://www.example.be', ApplicationForm::normaliseUrl('  www.example.be '));
        $this->assertSame('https://instagram.com/sam', ApplicationForm::normaliseUrl('instagram.com/sam'));
        $this->assertSame('http://example.be', ApplicationForm::normaliseUrl('http://example.be'));
        $this->assertSame('@sam', ApplicationForm::normaliseUrl('@sam'));
        $this->assertSame('javascript:alert(1)', ApplicationForm::normaliseUrl('javascript:alert(1)'));
        $this->assertSame('', ApplicationForm::normaliseUrl('   '));
    }

    #[DataProvider('urlFields')]
    public function test_each_audience_stores_the_normalised_link(string $audience, string $field): void
    {
        $this->post('/'.$audience.'/apply', [...$this->validApplication($audience), $field => ' www.example.be/work '])
            ->assertSessionHasNoErrors();

        $this->assertSame('https://www.example.be/work', Application::firstOrFail()->answers[$field]);
    }

    public static function urlFields(): array
    {
        return [['makers', 'portfolio'], ['organisations', 'website'], ['volunteers', 'portfolio']];
    }

    public function test_a_link_that_is_still_not_a_link_gets_the_platform_hint(): void
    {
        $this->post('/volunteers/apply', [...$this->validApplication('volunteers'), 'portfolio' => '@sam'])
            ->assertSessionHasErrors(['portfolio' => 'Add the platform too, like instagram.com/yourname, or a website address.']);
    }

    #[DataProvider('audiences')]
    public function test_forms_render_messages_for_the_browser_and_one_summary_above_the_send_button(string $audience): void
    {
        $html = $this->withoutVite()->get('/'.$audience)->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        $this->assertStringContainsString('x-data="applicationForm"', $html);
        $this->assertStringContainsString('are required.', $html);
        $this->assertGreaterThan(3, $xpath->query('//*[@data-application-control and @data-msg-required]')->length);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-application-group and @data-msg-required]')->length);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-application-check and @data-msg-required]')->length);

        $this->assertSame(1, $xpath->query('//*[@data-error-summary]')->length);
        $position = fn (string $query) => strpos($html, $query);
        $this->assertLessThan($position('<button type="submit"'), $position('data-error-summary'));
        $this->assertGreaterThan($position('class="application-form__send"'), $position('data-error-summary'));
        $this->assertCount(1, $xpath->query('//*[contains(@class,"application-form__send")]//*[@data-verification-error]'));
        $this->assertSame($audience !== 'volunteers', str_contains($html, 'data-draft="application-draft:'.$audience.'"'));
    }

    public function test_link_fields_are_lenient_text_inputs(): void
    {
        foreach ([['makers', 'portfolio'], ['organisations', 'website'], ['volunteers', 'portfolio']] as [$audience, $field]) {
            $xpath = $this->xpath($this->withoutVite()->get('/'.$audience)->assertOk()->getContent());
            $this->assertCount(1, $xpath->query('//input[@name="'.$field.'" and @type="text" and @inputmode="url" and @autocomplete="url" and @data-kind="url" and @data-msg-type]'));
        }
    }

    public function test_long_answers_get_a_counter_and_the_phone_check_is_in_the_page(): void
    {
        $xpath = $this->xpath($this->withoutVite()->get('/makers')->assertOk()->getContent());

        $this->assertCount(1, $xpath->query('//*[@data-counter-for="motivation" and @data-limit="5000"]'));
        $this->assertCount(0, $xpath->query('//*[@data-counter-for="referral"]'));
        $this->assertCount(1, $xpath->query('//input[@name="phone" and @data-kind="phone" and @data-msg-type]'));
    }

    public function test_server_errors_land_in_the_shared_summary_and_next_to_the_fields(): void
    {
        $this->from('/volunteers')->post('/volunteers/apply', [...$this->formMetadata('volunteers'), 'email' => 'nope'])->assertRedirect();

        $html = $this->withCookie(config('session.cookie'), session()->getId())->withoutVite()->get('/volunteers')->getContent();
        $xpath = $this->xpath($html);

        $this->assertStringContainsString('answers need a look before you send.', $html);
        $this->assertCount(1, $xpath->query('//*[@data-error-summary and not(@hidden)]'));
        $this->assertCount(1, $xpath->query('//*[@id="email-error" and not(@hidden)]'));
        $this->assertCount(1, $xpath->query('//input[@name="email" and @aria-invalid="true"]'));
        $this->assertStringContainsString('That email looks incomplete.', $html);
    }

    public function test_the_receipt_clears_the_saved_draft(): void
    {
        $this->post('/makers/apply', $this->validApplication('makers'))->assertSessionHasNoErrors();

        $this->withoutVite()->get('/makers')->assertSee('data-draft-clear="application-draft:makers"', false);
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);

        return new \DOMXPath($document);
    }
}
