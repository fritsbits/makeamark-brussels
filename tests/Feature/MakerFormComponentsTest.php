<?php

namespace Tests\Feature;

use Tests\TestCase;

class MakerFormComponentsTest extends TestCase
{
    public function test_fields_and_choices_render_as_flux_controls(): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML($this->withoutVite()->get('/makers')->assertOk()->getContent());
        $xpath = new \DOMXPath($document);

        $main = $xpath->query('//ui-checkbox[@data-flux-checkbox and @name="main_skills[]"]');
        $backup = $xpath->query('//ui-checkbox[@data-flux-checkbox and @name="backup_skills[]"]');
        $this->assertCount(21, $main);
        $this->assertSame(
            array_map(fn ($node) => $node->getAttribute('value'), iterator_to_array($main)),
            array_map(fn ($node) => $node->getAttribute('value'), iterator_to_array($backup)),
        );
        foreach (['postal_code', 'municipality'] as $name) {
            $this->assertCount(1, $xpath->query('//input[@name="'.$name.'" and @type="text" and @required]'));
        }
        $this->assertCount(1, $xpath->query('//textarea[@name="other_skills" and @data-flux-textarea]'));
        $this->assertCount(1, $xpath->query('//button[@data-flux-button and @type="submit"]'));
        $this->assertCount(0, $xpath->query('//*[name()="flux:checkbox"]'));
    }

    public function test_mobile_number_is_a_required_tel_field_with_its_purpose_stated(): void
    {
        $html = $this->withoutVite()->get('/makers')->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        $inputs = $xpath->query('//input[@name="phone" and @type="tel" and @required and @maxlength="80" and @autocomplete="tel" and @data-flux-control]');
        $this->assertCount(1, $inputs);
        $this->assertStringContainsString('phone-hint', $inputs->item(0)->getAttribute('aria-describedby'));
        $this->assertCount(1, $xpath->query('//*[@id="phone-hint"]'));
        $this->assertStringContainsString("Only for reaching you during selection and on the day itself, if email doesn't get through.", html_entity_decode($html, ENT_QUOTES));
    }

    public function test_language_levels_use_flux_native_selects_with_all_choices(): void
    {
        $html = $this->withoutVite()->get('/makers')->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        foreach (['dutch', 'english', 'french'] as $language) {
            $selects = $xpath->query('//select[@name="'.$language.'" and @data-flux-select-native]');
            $this->assertCount(1, $selects, 'Language levels must use Flux native selects.');
            $this->assertCount(6, $xpath->query('option', $selects->item(0)));
        }
    }
}
