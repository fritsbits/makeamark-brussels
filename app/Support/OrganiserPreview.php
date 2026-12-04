<?php

namespace App\Support;

use App\Content\ApplicationWindow;
use App\Content\Homepage;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Lets organisers without an admin account try the site as it looks when the forms open.
 *
 * A secret link (`/preview/{token}`, token in `ORGANISER_PREVIEW_TOKEN`) marks the visitor's session.
 * Until the real opening, that session sees every page at the opening moment and can send the forms.
 * From the real opening on, the mark changes nothing: the site is simply open.
 */
final class OrganiserPreview
{
    private const SESSION_KEY = 'organiser_preview';

    /** Marks the session when the token matches the configured one; a missing or short configured token disables the link. */
    public static function enter(Request $request, string $token): bool
    {
        $expected = (string) config('services.organiser_preview.token');

        if (strlen($expected) < 24 || ! hash_equals($expected, $token)) {
            return false;
        }

        $request->session()->put(self::SESSION_KEY, true);

        return true;
    }

    public static function leave(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /** The opening moment to show, or null when this session has no preview or the forms are already open for real. */
    public static function moment(Request $request): ?CarbonImmutable
    {
        if (! $request->hasSession() || ! $request->session()->get(self::SESSION_KEY)) {
            return null;
        }

        $edition = app(Homepage::class)->currentEdition();
        $opens = ApplicationWindow::opens($edition);

        // A closing status is the emergency brake: the preview never reopens a closed edition.
        if ($opens === null || ! in_array($edition['status'], ['preparing', 'open'], true) || now()->gte($opens)) {
            return null;
        }

        return $opens;
    }

    /** The submission endpoint accepts a form from a preview session only while the edition waits for its opening date. */
    public static function allowsSubmission(Request $request, array $edition): bool
    {
        return $edition['status'] === 'preparing' && self::moment($request) !== null;
    }
}
