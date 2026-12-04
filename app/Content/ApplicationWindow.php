<?php

namespace App\Content;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The one rule for whether Maker and organisation applications are open.
 *
 * The edition dates decide, in Brussels time: open from the opening date and time until the end of the deadline day.
 * The authored status is only a brake: `closed`, `selected` and `done` keep the forms shut whatever the date.
 */
final class ApplicationWindow
{
    private const ZONE = 'Europe/Brussels';

    /** The status the site acts on: `preparing` before the window, `open` inside it, `closed` after it. */
    public static function status(array $edition, CarbonInterface $now): string
    {
        $authored = $edition['status'];

        if (! in_array($authored, ['preparing', 'open'], true)) {
            return $authored;
        }

        $opens = self::opens($edition);
        $closes = self::closes($edition);

        if ($opens === null && $closes === null) {
            return $authored;
        }

        $now = CarbonImmutable::instance($now);

        return match (true) {
            $opens !== null && $now->lt($opens) => 'preparing',
            $closes !== null && $now->gte($closes) => 'closed',
            default => 'open',
        };
    }

    /** The first moment the forms are open, or null when the edition sets no opening date. */
    public static function opens(array $edition): ?CarbonImmutable
    {
        if (blank($edition['applicationOpeningDate'] ?? null)) {
            return null;
        }

        return CarbonImmutable::parse($edition['applicationOpeningDate'].' '.($edition['applicationOpeningTime'] ?? '00:00'), self::ZONE);
    }

    /** The first moment the forms are closed again: midnight after the deadline day. */
    public static function closes(array $edition): ?CarbonImmutable
    {
        if (blank($edition['applicationDeadline'] ?? null)) {
            return null;
        }

        return CarbonImmutable::parse($edition['applicationDeadline'], self::ZONE)->startOfDay()->addDay();
    }

    /** True when the date, not a closing status, is why the forms are shut after the deadline. */
    public static function deadlinePassed(array $edition): bool
    {
        return in_array($edition['authoredStatus'] ?? $edition['status'], ['preparing', 'open'], true)
            && self::closes($edition)?->lte($edition['asOf'] ?? now()) === true;
    }

    /** The last day applications are accepted, for display. */
    public static function deadlineDay(array $edition): ?CarbonImmutable
    {
        return self::closes($edition)?->subDay();
    }
}
