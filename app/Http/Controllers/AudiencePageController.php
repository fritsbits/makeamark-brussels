<?php

namespace App\Http\Controllers;

use App\Content\Homepage;
use App\Content\SocialCards;
use App\Support\AdminPreview;
use App\Support\ApplicationForm;
use App\Support\ApplicationSpamProtection;
use App\Support\Audiences;
use App\Support\PreviewClock;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AudiencePageController extends Controller
{
    public function __invoke(string $audience, Request $request, Homepage $homepage): Response
    {
        $confirmation = request()->session()->pull('application_confirmations.'.$audience);
        $submitted = is_array($confirmation) && ($confirmation['expires_at'] ?? 0) >= time();

        $page = self::pageData($audience, $homepage->data(PreviewClock::resolve($request)));
        $response = response()->view('audience', [
            ...$page,
            'submitted' => $submitted,
            'emailSent' => $submitted && ($confirmation['email_sent'] ?? false),
        ]);

        // A closed form shown to an admin must never be cached and served to the public.
        return $page['adminPreview'] || PreviewClock::state($request) !== null ? $response->header('Cache-Control', 'private, no-store') : $response;
    }

    /** Shared with the local messaging preview, which renders the same page. */
    public static function pageData(string $audience, array $data): array
    {
        $definition = Audiences::find($audience);
        $adminPreview = AdminPreview::active($definition, $data['edition']);
        $submissionToken = ApplicationForm::token(request(), $audience);

        return [
            ...$data,
            'audience' => $audience,
            'definition' => $definition,
            'applicationsOpen' => $adminPreview || $definition->isOpen($data['edition']),
            'adminPreview' => $adminPreview,
            'applicationUrl' => '#application',
            'submitted' => false,
            'emailSent' => false,
            'submissionToken' => $submissionToken,
            'spamStartedToken' => ApplicationSpamProtection::issue(request(), (string) $data['edition']['year'], $audience, $submissionToken),
            'pageTitle' => $definition->pageTitle.' · Make a Mark Brussels',
            'pageDescription' => $definition->pageDescription,
            'socialImage' => app(SocialCards::class)->url($audience),
            'socialImageAlt' => app(SocialCards::class)->card($audience)['alt'],
        ];
    }
}
