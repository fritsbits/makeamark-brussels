<?php

namespace App\Http\Controllers;

use App\Support\EditionCalendar;
use Illuminate\Http\Response;

class EditionCalendarController extends Controller
{
    public function __invoke(int $year): Response
    {
        return response(EditionCalendar::forYear($year)->ics())
            ->header('Content-Type', 'text/calendar; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="make-a-mark-brussels-'.$year.'.ics"')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
