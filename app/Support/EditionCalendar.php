<?php

namespace App\Support;

use App\Content\Homepage;
use DateTimeImmutable;

/** One event definition for website links, receipt emails and calendar downloads. */
final class EditionCalendar
{
    public readonly int $year;

    public readonly string $title;

    public readonly string $dateLabel;

    public readonly string $location;

    public readonly string $description;

    private readonly DateTimeImmutable $start;

    private readonly DateTimeImmutable $end;

    private readonly string $url;

    private readonly string $uid;

    public function __construct(array $edition, array $site)
    {
        $this->year = (int) $edition['year'];
        $this->title = $edition['calendar']['title'] ?? $site['name'].' '.$this->year.' · save the date';
        $this->dateLabel = $edition['dates'];
        $this->location = $edition['calendar']['location'] ?? '';
        $this->start = new DateTimeImmutable($edition['startDate']);
        // Edition endDate is inclusive; calendar all-day end dates are exclusive.
        $this->end = (new DateTimeImmutable($edition['endDate'] ?? $edition['startDate']))->modify('+1 day');
        $this->url = rtrim($site['domain'], '/');
        $this->uid = 'makeamark-brussels-'.$this->year.'@'.parse_url($this->url, PHP_URL_HOST);
        $this->description = 'Save-the-date placeholder. Schedule and further location details to follow. '
            .'Applying does not guarantee a place. We will contact you about selection and next steps.'
            ."\n\n".$this->url;
    }

    public static function forYear(int $year): self
    {
        abort_unless($year >= 1000 && $year <= 9999, 404);
        $path = resource_path('content/editions/'.$year.'.json');
        abort_unless(is_file($path), 404);

        return new self(
            json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR),
            app(Homepage::class)->site(),
        );
    }

    /** @return array<string, string> */
    public function links(): array
    {
        $google = http_build_query([
            'action' => 'TEMPLATE', 'text' => $this->title,
            'dates' => $this->start->format('Ymd').'/'.$this->end->format('Ymd'),
            'details' => $this->description, 'location' => $this->location,
        ], '', '&', PHP_QUERY_RFC3986);
        $outlook = http_build_query([
            'path' => '/calendar/action/compose', 'rru' => 'addevent', 'allday' => 'true',
            'subject' => $this->title, 'startdt' => $this->start->format('Y-m-d'),
            'enddt' => $this->end->format('Y-m-d'),
            'body' => $this->description, 'location' => $this->location,
        ], '', '&', PHP_QUERY_RFC3986);
        $download = route('edition.calendar', ['year' => $this->year]);

        return [
            'Google Calendar' => 'https://calendar.google.com/calendar/render?'.$google,
            'Outlook.com' => 'https://outlook.live.com/calendar/deeplink/compose?'.$outlook,
            'Microsoft 365' => 'https://outlook.office.com/calendar/deeplink/compose?'.$outlook,
            'Apple or other calendar (.ics)' => $download,
        ];
    }

    public function ics(): string
    {
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Make a Mark Brussels//Edition Calendar//EN',
            'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT', 'UID:'.$this->uid,
            'DTSTAMP:'.gmdate('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$this->start->format('Ymd'),
            'DTEND;VALUE=DATE:'.$this->end->format('Ymd'),
            'SUMMARY:'.$this->escape($this->title), 'LOCATION:'.$this->escape($this->location),
            'DESCRIPTION:'.$this->escape($this->description), 'URL:'.$this->url,
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function escape(string $value): string
    {
        return str_replace(["\r\n", "\r", "\n"], '\\n', str_replace(
            ['\\', ';', ','], ['\\\\', '\\;', '\\,'], $value,
        ));
    }

    private function fold(string $line): string
    {
        $folded = [];
        $limit = 75;
        while (strlen($line) > $limit) {
            $part = mb_strcut($line, 0, $limit, 'UTF-8');
            $folded[] = $part;
            $line = substr($line, strlen($part));
            $limit = 74; // Continuation lines start with a space.
        }
        $folded[] = $line;

        return implode("\r\n ", $folded);
    }
}
