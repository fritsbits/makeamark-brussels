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

    /** @param list<string> $next Paragraphs under "What happens next". */
    private function __construct(
        public string $saved,
        public array $next,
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

        return new self(
            saved: 'Thank you! Your '.$label.' application has been saved for the '.$edition['year'].' edition.',
            next: [implode(' ', array_filter($sentences))],
            signoff: $signoff,
            email: $site['email'],
            phone: $site['phone']['number'],
            phoneContact: $site['phone']['name'],
        );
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
