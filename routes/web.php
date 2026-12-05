<?php

use App\Content\Homepage;
use App\Content\SocialCards;
use App\Content\SolumobCaseStudy;
use App\Http\Controllers\ApplicationPageController;
use App\Http\Controllers\ApplicationSubmissionController;
use App\Http\Controllers\AudiencePageController;
use App\Http\Controllers\CaseStudyPreviewController;
use App\Http\Controllers\EditionCalendarController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\MessagingPreviewController;
use App\Http\Controllers\OrganiserPreviewController;
use App\Http\Controllers\PrivacyNoticeController;
use App\Support\Audiences;
use Illuminate\Support\Facades\Route;

// Local creative tooling, outside the public website and sitemap.
if (app()->environment('local', 'testing')) {
    Route::get('/tools/case-studies/solumob', [CaseStudyPreviewController::class, 'preview'])->name('tools.case-studies.solumob');
    Route::get('/tools/case-studies/solumob/media/{image}', [CaseStudyPreviewController::class, 'media'])->name('tools.case-studies.solumob.media');
    Route::get('/tools/messaging/compare', [MessagingPreviewController::class, 'compare'])->name('tools.messaging.compare');
    Route::get('/tools/messaging/original', [MessagingPreviewController::class, 'original'])->name('tools.messaging.original');
    Route::get('/tools/messaging', [MessagingPreviewController::class, 'home'])->name('tools.messaging.home');
    Route::get('/tools/messaging/{audience}', [MessagingPreviewController::class, 'audience'])
        ->whereIn('audience', ['makers', 'organisations'])->name('tools.messaging.audience');

    Route::get('/tools/confirmation/{audience}', [MessagingPreviewController::class, 'confirmation'])
        ->whereIn('audience', Audiences::slugs())->name('tools.confirmation');

    Route::get('/tools/riso', function (Homepage $homepage) {
        abort_unless(app()->environment('local', 'testing'), 404);

        return response()->view('tools.riso', ['site' => $homepage->site()])->header('X-Robots-Tag', 'noindex, nofollow');
    })->name('tools.riso');
    // Source for the share images; scripts/build-social-images.cjs captures each one to public/social/.
    Route::get('/tools/social-cards/{page}', function (string $page, Homepage $homepage, SocialCards $cards) {
        abort_unless(app()->environment('local', 'testing') && in_array($page, $cards->pages(), true), 404);

        return response()->view('tools.social-card', ['site' => $homepage->site(), 'page' => $page, 'card' => $cards->card($page)])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    })->name('tools.social-cards');
    Route::get('/tools/riso/sample', function () {
        abort_unless(app()->environment('local', 'testing'), 404);

        return response()->file(resource_path('images/riso-sample.png'));
    });
}

Route::get('/', HomepageController::class)->name('home');
Route::get('/calendar/{year}.ics', EditionCalendarController::class)->where('year', '[0-9]{4}')->name('edition.calendar');
Route::get('/privacy', PrivacyNoticeController::class)->name('privacy');
Route::get('/preview/leave', [OrganiserPreviewController::class, 'leave'])->name('organiser-preview.leave');
Route::get('/preview/{token}', [OrganiserPreviewController::class, 'enter'])->middleware('throttle:10,1')->name('organiser-preview.enter');
Route::get('/case-studies/solumob', CaseStudyPreviewController::class)->name('case-studies.solumob');
Route::get('/case-studies/solumob/media/{image}', [CaseStudyPreviewController::class, 'media'])->name('case-studies.solumob.media');
Route::get('/{audience}/apply', ApplicationPageController::class)->whereIn('audience', Audiences::slugs())->name('audience.apply');
Route::post('/{audience}/apply', ApplicationSubmissionController::class)->whereIn('audience', Audiences::slugs())->middleware('throttle:5,1')->name('audience.apply.submit');
Route::get('/{audience}', AudiencePageController::class)->whereIn('audience', Audiences::slugs())->name('audience.show');

Route::get('/sitemap-index.xml', function (Homepage $homepage) {
    $domain = rtrim($homepage->site()['domain'], '/');

    return response('<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>'.$domain.'/sitemap-0.xml</loc></sitemap></sitemapindex>')
        ->header('Content-Type', 'application/xml');
});

Route::get('/sitemap-0.xml', function (Homepage $homepage, SolumobCaseStudy $caseStudy) {
    $domain = rtrim($homepage->site()['domain'], '/');

    $paths = collect(['', ...Audiences::slugs(), 'privacy']);
    if ($caseStudy->isPublished()) {
        $paths->push('case-studies/solumob');
    }
    $urls = $paths->map(fn (string $path): string => '<url><loc>'.$domain.'/'.$path.'</loc></url>')->implode('');

    return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>')
        ->header('Content-Type', 'application/xml');
});
