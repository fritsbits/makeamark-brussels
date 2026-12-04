<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeImmutable;

/**
 * What an applicant is told after applying, written once for the confirmation page and the receipt mail.
 *
 * Each audience has its own wording. The reply sentence only exists until the reply date has passed.
 */
final readonly class ApplicationConfirmation
{
    private const TEAM = 'Team Make a Mark Brussels (Gwen & Piet & Bernard & Frederik)';

    /**
     * @param  list<string>  $next  Paragraphs under "What happens next" (the receipt mail uses these).
     * @param  list<array{key: string, when: string, title: string, body: ?string}>  $steps  The same story as a sequence, for the page.
     */
    private function __construct(
        public string $saved,
        public array $next,
        public array $steps,
        public ?string $closing,
        public ?string $signoff,
        public string $email,
        public string $phone,
        public string $phoneContact,
    ) {}

    public static function for(Audience $audience, array $edition, array $site, ?CarbonInterface $now = null): self
    {
        $reply = self::replySentence($edition, $now ?? now('Europe/Brussels'));
        $noGuarantee = 'Applying does not guarantee a place.';

        [$label, $sentences, $signoff] = match ($audience->slug) {
            'makers' => ['Maker', [
                'Depending on the needs of the projects and the required skills, we will make a selection of Makers.',
                $reply, $noGuarantee, 'Looking forward to meeting you!',
            ], self::TEAM],
            'organisations' => ['Organisation', [
                'Based on your needs and the available expertise, we will make a selection of '.$edition['organisationCount'].' organisations.',
                $reply, 'Looking forward to meeting you!',
            ], self::TEAM],
            'volunteers' => ['volunteer', [
                'We will review your work and availability as part of selection.',
                $noGuarantee, $reply,
            ], null],
        };

        // The last sentence of the maker and organisation text is the warm sign-off line; the page sets it apart.
        $closing = $audience->slug === 'volunteers' ? null : array_pop($sentences);
        $selection = implode(' ', array_filter($sentences));

        return new self(
            saved: 'Thank you! Your '.$label.' application has been saved for the '.$edition['year'].' edition.',
            next: [implode(' ', array_filter([...$sentences, $closing]))],
            steps: self::steps($audience, $edition, $selection, $reply),
            closing: $closing,
            signoff: $signoff,
            email: $site['email'],
            phone: $site['phone']['number'],
            phoneContact: $site['phone']['name'],
        );
    }

    /** Applied, selection, planning meeting, the day. Volunteers get no team, so their story stops at selection. */
    private static function steps(Audience $audience, array $edition, string $selection, ?string $reply): array
    {
        $steps = [
            ['key' => 'applied', 'when' => 'Done', 'title' => 'You applied', 'body' => null],
            ['key' => 'selection', 'when' => $reply ? 'By '.(new DateTimeImmutable($edition['selectionReplyDate']))->format('j M') : 'Next', 'title' => 'Selection', 'body' => $selection],
        ];

        $planning = match ($audience->slug) {
            'makers' => 'We match teams around each organisation’s challenge. Selected Makers then meet their team and organisation in a planning meeting.',
            'organisations' => 'We match a team of Makers to your challenge. You meet them in a planning meeting before the event.',
            default => null,
        };

        if ($planning) {
            $steps[] = ['key' => 'planning', 'when' => 'Before the day', 'title' => 'Planning meeting', 'body' => $planning];
            $steps[] = ['key' => 'day', 'when' => 'The day', 'title' => $edition['dates'], 'body' => $edition['calendar']['location'] ?? null];
        }

        return $steps;
    }

    /** Where a phone link should dial: digits only. */
    public function phoneHref(): string
    {
        return 'tel:'.preg_replace('/\D+/', '', $this->phone);
    }

    private static function replySentence(array $edition, CarbonInterface $now): ?string
    {
        $date = $edition['selectionReplyDate'] ?? null;

        if (blank($date) || $now->copy()->setTimezone('Europe/Brussels')->toDateString() > $date) {
            return null;
        }

        return 'Expect to hear from us by '.(new DateTimeImmutable($date))->format('j F Y').'.';
    }
}
