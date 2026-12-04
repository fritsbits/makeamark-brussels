<?php

namespace App\Support;

use App\Models\Application;
use Illuminate\Support\Collection;

/** Turns the applications of one audience into a table for the CSV export: every answer field gets a column. */
class ApplicationExport
{
    public const SEPARATOR = '; ';

    /** Long free-text answers go last, so the short ones (residence, skills, availability) are visible at first glance in a sheet. */
    private const LONG_TEXT = ['mission', 'challenge', 'motivation', 'other_skills', 'team_preferences', 'role_notes', 'referral'];

    /** Contact details live in the model, not under their answer keys; the export shows them first. */
    private const IDENTITY = ['name', 'email', 'contact_name'];

    /**
     * Answer columns, keyed by stored answer key, in form order. Derived from the audience's form definition,
     * so a field added to the form appears in the export without further work.
     *
     * @return array<string, string> heading by answer key
     */
    public static function answerColumns(string $audience): array
    {
        $definition = Audiences::find($audience);
        $columns = [];

        foreach ([...array_keys($definition->fields), ...$definition->checkboxes, ...array_keys($definition->lists)] as $key) {
            if (! in_array($key, self::IDENTITY, true)) {
                $columns[$key] = AnswerLabels::label($key, $audience);
            }
        }

        uksort($columns, fn (string $a, string $b): int => in_array($a, self::LONG_TEXT, true) <=> in_array($b, self::LONG_TEXT, true));

        return $columns;
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return array{0: list<string>, 1: list<list<string>>} the heading row and the data rows
     */
    public static function table(string $audience, Collection $applications): array
    {
        $answerColumns = self::answerColumns($audience);

        // Answers saved by an earlier version of the form keep their own column, after the current ones.
        foreach ($applications as $application) {
            foreach (array_keys($application->answers ?? []) as $key) {
                if (! isset($answerColumns[$key]) && ! in_array($key, self::IDENTITY, true)) {
                    $answerColumns[$key] = AnswerLabels::label($key, $audience);
                }
            }
        }

        $makers = $audience === 'makers';
        $volunteers = $audience === 'volunteers';

        $headings = ['Edition', 'Status', 'Applied', $audience === 'organisations' ? 'Contact name' : 'Name', 'Email'];
        foreach ($answerColumns as $key => $heading) {
            $headings[] = $heading;
            if ($makers && $key === 'municipality') {
                $headings[] = 'Lives in Brussels';
            }
        }
        array_push($headings, 'Team', ...($volunteers ? ['Assigned roles'] : []));

        $rows = $applications->map(function (Application $application) use ($answerColumns, $makers, $volunteers, $audience): array {
            $answers = $application->answers ?? [];
            $row = [
                (string) $application->edition_year,
                ApplicationStatus::options()[$application->status] ?? $application->status,
                $application->created_at?->format('Y-m-d H:i') ?? '',
                (string) $application->contact_name,
                (string) $application->email,
            ];

            foreach (array_keys($answerColumns) as $key) {
                $row[] = implode(self::SEPARATOR, AnswerLabels::items($key, $answers[$key] ?? null, $answers));
                if ($makers && $key === 'municipality') {
                    $row[] = ucfirst($application->lives_in_brussels ?? BrusselsResidence::UNKNOWN);
                }
            }

            $teams = $audience === 'organisations' ? collect([$application->organisationTeam]) : $application->teams;
            $row[] = $teams->filter()->pluck('name')->implode(self::SEPARATOR);
            if ($volunteers) {
                $row[] = implode(self::SEPARATOR, array_map(fn ($role) => VolunteerRoles::options()[$role] ?? (string) $role, $application->assigned_roles ?? []));
            }

            return array_map(self::safe(...), $row);
        })->all();

        return [array_map(self::safe(...), $headings), $rows];
    }

    /** Stops a spreadsheet from reading a typed answer as a formula. Phone numbers such as "+32 470 12 34 56" stay as typed. */
    private static function safe(string $cell): string
    {
        if ($cell === '' || ! in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return $cell;
        }

        return preg_match('/\A[+-]?[\d\s().\/-]+\z/', $cell) === 1 ? $cell : "'".$cell;
    }
}
