<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Support\ApplicationExport;
use App\Support\Audiences;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationExportController extends Controller
{
    /** All applications of one audience as a UTF-8 CSV with a byte order mark, so Excel and Google Sheets show accents correctly. */
    public function __invoke(string $audience): StreamedResponse
    {
        abort_unless(in_array($audience, Audiences::slugs(), true), 404);
        Gate::authorize('viewAny', Application::class);

        $applications = Application::query()->where('audience', $audience)
            ->with($audience === 'organisations' ? 'organisationTeam' : 'teams')
            ->orderByDesc('edition_year')->orderBy('id')->get();
        [$headings, $rows] = ApplicationExport::table($audience, $applications);

        return response()->streamDownload(function () use ($headings, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ([$headings, ...$rows] as $row) {
                fputcsv($out, $row, ',', '"', '\\', "\r\n");
            }
            fclose($out);
        }, 'make-a-mark-'.$audience.'-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
