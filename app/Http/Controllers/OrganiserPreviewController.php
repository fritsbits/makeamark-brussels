<?php

namespace App\Http\Controllers;

use App\Support\OrganiserPreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrganiserPreviewController extends Controller
{
    /** Marks the session and lands on the homepage, so the token does not stay in the address bar or a referrer. */
    public function enter(Request $request, string $token): RedirectResponse
    {
        abort_unless(OrganiserPreview::enter($request, $token), 404);

        return redirect()->route('home')->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
    }

    public function leave(Request $request): RedirectResponse
    {
        OrganiserPreview::leave($request);

        return redirect()->route('home');
    }
}
