<?php

namespace App\Http\Controllers;

use App\Content\Homepage;
use App\Support\PreviewClock;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HomepageController extends Controller
{
    public function __invoke(Request $request, Homepage $homepage): Response
    {
        $response = response()->view('home', $homepage->data(PreviewClock::resolve($request)));

        // A simulated moment is for the admin only and must never be cached for the public.
        return PreviewClock::state($request) !== null ? $response->header('Cache-Control', 'private, no-store') : $response;
    }
}
