<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;

/**
 * Lets a logged-in admin view the pages as they look at another moment, with `?preview_at=2026-12-05T09:00` (Brussels time).
 *
 * Only what the application window displays follows this clock.
 * The submission endpoint never asks for it and always uses the real time.
 * For everyone who is not an admin the parameter does not exist.
 * An organiser preview session ({@see OrganiserPreview}) gets the opening moment on every page instead.
 */
final class PreviewClock
{
    public const PARAMETER = 'preview_at';

    private const ZONE = 'Europe/Brussels';

    private const FORMATS = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'];

    /**
     * The simulated moment for this request, or null for the real clock.
     * Remembers the outcome on the request so the banner can show it.
     */
    public static function resolve(Request $request): ?CarbonImmutable
    {
        // Read the raw query bag: an empty value must count as invalid, not as absent.
        $query = $request->query->all();

        if (! array_key_exists(self::PARAMETER, $query) || ! AdminPreview::allowed()) {
            $at = OrganiserPreview::moment($request);
            if ($at !== null) {
                $request->attributes->set(self::PARAMETER, ['raw' => '', 'at' => $at, 'organiser' => true]);
            }

            return $at;
        }

        $raw = $query[self::PARAMETER];
        $at = is_string($raw) ? self::parse($raw) : null;
        $request->attributes->set(self::PARAMETER, ['raw' => is_string($raw) ? $raw : '', 'at' => $at]);

        return $at;
    }

    /** Strict parse: the text must round-trip, so `2026-13-45` is invalid instead of rolling over. */
    public static function parse(string $value): ?CarbonImmutable
    {
        $value = trim($value);

        foreach (self::FORMATS as $format) {
            try {
                $at = CarbonImmutable::createFromFormat('!'.$format, $value, self::ZONE);
            } catch (InvalidFormatException) {
                continue;
            }

            if ($at !== false && $at->format($format) === $value) {
                return $at;
            }
        }

        return null;
    }

    /** What the banner needs: null when no admin asked for a moment and no organiser preview applies. */
    public static function state(Request $request): ?array
    {
        return $request->attributes->get(self::PARAMETER);
    }
}
