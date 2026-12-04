<?php

namespace Tests\Feature;

use App\Content\Homepage;
use App\Mail\ApplicationReceived;
use App\Support\EditionCalendar;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditionCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_download_reserves_exactly_one_all_day_event_with_a_stable_identity(): void
    {
        $response = $this->get('/calendar/2027.ics')->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="make-a-mark-brussels-2027.ics"');

        $ics = preg_replace('/\r\n /', '', $response->getContent());
        $this->assertStringContainsString("DTSTART;VALUE=DATE:20270313\r\n", $ics);
        $this->assertStringContainsString("DTEND;VALUE=DATE:20270314\r\n", $ics);
        $this->assertStringContainsString('UID:makeamark-brussels-2027@letsmakeamark.brussels', $ics);
        $this->assertStringContainsString('LOCATION:Impact House\\, Brussels', $ics);
        $this->assertStringContainsString('Applying does not guarantee a place.', $ics);
        $this->assertSame(1, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertStringNotContainsString('ATTENDEE', $ics);
        $this->assertStringNotContainsString('ORGANIZER', $ics);
    }

    public function test_unknown_or_malformed_edition_downloads_are_not_found(): void
    {
        foreach (['1999', '99999999999999999999', 'latest', '2027x'] as $year) {
            $this->get('/calendar/'.$year.'.ics')->assertNotFound();
        }
    }

    public function test_provider_links_encode_the_same_event_and_exclusive_end_date(): void
    {
        $data = app(Homepage::class)->data();
        $links = (new EditionCalendar($data['edition'], $data['site']))->links();
        parse_str(parse_url($links['Google Calendar'], PHP_URL_QUERY), $google);
        $this->assertSame('calendar.google.com', parse_url($links['Google Calendar'], PHP_URL_HOST));
        $this->assertSame('TEMPLATE', $google['action']);
        $this->assertSame('20270313/20270314', $google['dates']);
        $this->assertSame('Impact House, Brussels', $google['location']);
        $this->assertStringContainsString('Applying does not guarantee a place.', $google['details']);

        foreach (['Outlook.com' => 'outlook.live.com', 'Microsoft 365' => 'outlook.office.com'] as $label => $host) {
            parse_str(parse_url($links[$label], PHP_URL_QUERY), $outlook);
            $this->assertSame($host, parse_url($links[$label], PHP_URL_HOST));
            $this->assertSame('/calendar/deeplink/compose', parse_url($links[$label], PHP_URL_PATH));
            $this->assertSame('true', $outlook['allday']);
            $this->assertSame('2027-03-13', $outlook['startdt']);
            $this->assertSame('2027-03-14', $outlook['enddt']);
            $this->assertSame($google['text'], $outlook['subject']);
            $this->assertSame($google['details'], $outlook['body']);
        }
        $this->assertStringEndsWith('/calendar/2027.ics', $links['Apple or other calendar (.ics)']);
        $this->assertCount(count($links), array_unique($links), 'Each calendar link appears once.');
    }

    public function test_ics_escapes_text_and_folds_utf8_without_property_injection(): void
    {
        $data = app(Homepage::class)->data();
        $title = str_repeat('Équipe créative ', 12).", test; path\\draft\r\nBEGIN:INJECTED";
        $edition = [...$data['edition'], 'calendar' => ['title' => $title, 'location' => 'Room A; floor 1, Brussels']];
        $calendar = new EditionCalendar($edition, $data['site']);
        $ics = $calendar->ics();
        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        $unfolded = str_replace("\r\n ", '', $ics);
        $this->assertStringContainsString('\\, test\\; path\\\\draft\\nBEGIN:INJECTED', $unfolded);
        $this->assertStringNotContainsString("\r\nBEGIN:INJECTED", $unfolded);
        parse_str(parse_url($calendar->links()['Google Calendar'], PHP_URL_QUERY), $query);
        $this->assertSame($title, $query['text']);
    }

    public function test_selected_application_and_receipt_surfaces_offer_optional_calendar_links(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        foreach (['makers', 'organisations', 'volunteers'] as $audience) {
            $html = $this->withoutVite()->get('/'.$audience)->assertOk()->getContent();
            $document = new \DOMDocument;
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);
            $this->assertCount(1, $xpath->query('//*[@data-edition-calendar]'));
            $this->assertCount(1, $xpath->query('//*[@data-edition-calendar]//button[@type="button"]'));
            $this->assertGreaterThan(0, $xpath->query('//*[@data-edition-calendar]//a[contains(@href,"/calendar/2027.ics")]')->length);
            $this->assertCount(0, $xpath->query('//*[@data-edition-calendar]//input'));
            $this->assertCount(1, $xpath->query('//*[@data-edition-calendar]//a[contains(@href,"/calendar/2027.ics") and not(ancestor::noscript)]'), 'With JavaScript, the .ics download appears once.');
            $this->assertCount(1, $xpath->query('//*[@data-edition-calendar]//noscript//a[contains(@href,"/calendar/2027.ics")]'), 'The plain download link only shows without JavaScript.');
            $this->assertCount($audience === 'organisations' ? 1 : 0, $xpath->query('//*[@data-edition-calendar]//*[contains(@class,"edition-calendar__date")]'));
            if ($audience !== 'organisations') {
                $this->assertCount(1, $xpath->query('//ui-checkbox[@name="date_confirmed" and @required]'));
                $this->assertCount(0, $xpath->query('//ui-checkbox[@name="date_confirmed" and @checked]'));
            }
            $this->withSession(['application_confirmations.'.$audience => [
                'expires_at' => time() + 600, 'email_sent' => true,
            ]])->get('/'.$audience)->assertOk()->assertSee('data-edition-calendar', false);
        }
        $this->withoutVite()->get('/')->assertDontSee('data-edition-calendar', false);
        $this->withEditionStatus('preparing');
        $this->get('/makers')->assertDontSee('data-edition-calendar', false);
    }

    public function test_receipt_email_uses_its_edition_and_excludes_applicant_data_from_calendar_links(): void
    {
        $this->app->instance(Homepage::class, new class extends Homepage
        {
            public function data(?CarbonInterface $at = null): array
            {
                $data = parent::data($at);
                $data['edition']['year'] = 2031;

                return $data;
            }
        });
        $html = (new ApplicationReceived('Calendar Tester', 'makers', 2027))->render();
        $this->assertStringContainsString('/calendar/2027.ics', $html);
        $this->assertStringContainsString('Saturday 13 March 2027', $html);
        $this->assertStringNotContainsString('/calendar/2031.ics', $html);
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $links = (new \DOMXPath($document))->query('//a[starts-with(@href, "http")]');
        $this->assertCount(4, $links);
        foreach ($links as $link) {
            $this->assertStringNotContainsString('Calendar Tester', urldecode($link->getAttribute('href')));
        }
        $this->assertStringContainsString('Applying does not guarantee a place.', $html);
    }
}
