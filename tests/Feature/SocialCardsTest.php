<?php

namespace Tests\Feature;

use Tests\TestCase;

class SocialCardsTest extends TestCase
{
    public function test_each_audience_page_shares_its_own_card_and_other_pages_share_the_home_card(): void
    {
        foreach (['makers', 'organisations', 'volunteers'] as $audience) {
            $this->withoutVite()->get('/'.$audience)->assertOk()
                ->assertSee('https://letsmakeamark.brussels/social/'.$audience.'.png?v=', false)
                ->assertSee('property="og:image:width" content="1200"', false);
            $this->assertFileExists(public_path('social/'.$audience.'.png'));
        }

        $this->withoutVite()->get('/privacy')->assertOk()->assertSee('/social/home.png?v=', false);
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('social/home.png')), 0, 2));
    }

    public function test_the_card_carries_the_page_headline_and_alt_text_names_it(): void
    {
        $this->withoutVite()->get('/tools/social-cards/organisations')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Get a Maker team to bring a long-waiting project to life.')
            ->assertSee('For social organisations')
            ->assertSee('Saturday 13 March 2027');
        $this->withoutVite()->get('/organisations')
            ->assertSee('content="Make a Mark Brussels. Get a Maker team to bring a long-waiting project to life. For social organisations, Saturday 13 March 2027."', false);
        $this->withoutVite()->get('/tools/social-cards/unknown')->assertNotFound();
        $this->get('/sitemap-0.xml')->assertDontSee('/tools/social-cards');
    }

    public function test_card_sources_are_local_only(): void
    {
        $this->app['env'] = 'production';
        $this->withoutVite()->get('/tools/social-cards/home')->assertNotFound();
    }
}
