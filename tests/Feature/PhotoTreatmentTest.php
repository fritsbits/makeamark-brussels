<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PhotoTreatmentTest extends TestCase
{
    public function test_gallery_photos_share_monochrome_treatment_and_original_reveal_while_the_hero_stays_in_colour(): void
    {
        $html = $this->withoutVite()->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<img src="\/images\/edition-2026-group\.1200\.webp" srcset="[^"]+"\s+class="hero-group__img"/', $html);
        $this->assertSame(1, substr_count($html, '/images/edition-2026-group.1200.webp 1200w'), 'The group photo shows once, in the hero, not again in the gallery.');
        $this->assertSame(10, substr_count($html, 'data-photo-treatment="monochrome"'));
        $this->assertSame(10, substr_count($html, 'class="photo-reveal__original"'));
        $this->assertStringContainsString('Return to desaturated photo:', $html);
        $this->assertStringNotContainsString('polaroid__photo duo', $html);
        $this->assertStringNotContainsString('/images/story-3.320.webp', $html);
    }

    public function test_photo_component_keeps_the_original_when_no_treatment_is_selected(): void
    {
        $html = Blade::render('<x-photo file="story-3.jpg" :widths="[240, 320, 640]" :default-width="320" alt="Original photo" width="320" height="569" loading="lazy" />');
        $this->assertStringContainsString('src="/images/story-3.320.webp"', $html);
        $this->assertStringContainsString('/images/story-3.240.webp 240w', $html);
        $this->assertStringNotContainsString('/treatments/', $html);
        $this->assertStringContainsString('alt="Original photo"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }
}
