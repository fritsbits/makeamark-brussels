<?php

namespace App\Support;

use App\Models\Application;
use Illuminate\Support\Str;

/** Builds the data for the two print views; the briefing never carries contact details. */
class ApplicationPrint
{
    private const SEPARATOR = '; ';

    /** Briefing for Makers: organisation name, refined brief, skills, themes and languages only. */
    public static function briefing(Application $organisation): array
    {
        $answers = $organisation->answers ?? [];
        $languages = $answers['organisation_languages'] ?? $answers['languages'] ?? [];

        return [
            'name' => $organisation->display_name,
            'edition' => $organisation->edition_year,
            'brief' => $organisation->refined_brief,
            'areas' => ChallengeAreas::labels($answers['challenge_areas'] ?? [], $answers['challenge_other'] ?? null),
            'skills' => array_map(fn (string $skill): string => Skills::options()[$skill] ?? $skill, $organisation->skills_needed ?? []),
            'themes' => $organisation->themes ?? [],
            'languages' => self::list($languages),
        ];
    }

    /** Sheet for one Maker, for the selection team: what matters for matching, never the email address or phone number. */
    public static function maker(Application $maker): array
    {
        $answers = $maker->answers ?? [];
        $text = fn (string $key): string => is_string($answers[$key] ?? null) ? trim($answers[$key]) : '';
        $items = fn (string $key): array => AnswerLabels::items($key, $answers[$key] ?? null, $answers);

        $experience = $items('work_experience')[0] ?? null;
        if (($answers['work_experience'] ?? null) === WorkExperience::OTHER && $text('work_experience_other') !== '') {
            $experience = $text('work_experience_other');
        }
        $experience ??= $text('work_experience_other') ?: null;

        $place = $text('municipality');
        $languages = collect(['dutch' => 'Dutch', 'english' => 'English', 'french' => 'French'])
            ->filter(fn (string $label, string $key): bool => $text($key) !== '')
            ->map(fn (string $label, string $key): string => $label.' '.$text($key).'/5')->values()->all();
        if ($text('other_languages') !== '') {
            $languages[] = $text('other_languages');
        }

        $facts = [
            'Lives in Brussels' => ucfirst($maker->lives_in_brussels ?? BrusselsResidence::UNKNOWN),
            'Municipality' => $place !== '' ? $place : 'Not supplied',
            'Work experience' => $experience ?? 'Not supplied',
            'Planning meeting slots' => implode(self::SEPARATOR, $items('meeting_slots')) ?: ($text('meeting_availability') ?: 'Not supplied'),
            'Languages' => implode(self::SEPARATOR, $languages) ?: 'Not supplied',
        ];

        $lists = array_filter([
            'Main skills' => $items('main_skills'),
            'Backup skills' => $items('backup_skills'),
            'Themes' => self::list($answers['themes'] ?? []),
        ]);

        $links = [];
        foreach (['portfolio' => $text('portfolio'), 'social_media' => $text('social_media')] as $key => $value) {
            if ($value === '') {
                continue;
            }
            $isUrl = filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
            $links[] = ['text' => $value, 'url' => $isUrl ? $value : null];
        }

        return [
            'name' => $maker->display_name,
            'edition' => $maker->edition_year,
            'facts' => $facts,
            'lists' => $lists,
            'links' => $links,
            'texts' => array_filter([
                'Other skills' => $text('other_skills'),
                'Motivation' => $text('motivation'),
                'Team preferences' => $text('team_preferences'),
            ]),
        ];
    }

    /** The organisation's own copy of what it submitted, as label and value rows. */
    public static function answers(Application $application): array
    {
        $checks = ['youth_brussels_eligibility', 'assets_ready', 'planning_meeting', 'feedback_session', 'evening_presentation'];
        $labels = [
            'organisation_name' => 'Organisation name',
            'youth_brussels_eligibility' => 'Works with young people in Brussels',
            'mission' => 'Mission',
            'website' => 'Website',
            'social_media' => 'Social media',
            'challenge_areas' => 'Areas for improvement',
            'challenge' => 'Tell us more',
            'themes' => 'Themes',
            'organisation_languages' => 'Organisation languages',
            'contact_name' => 'Contact person',
            'email' => 'Email',
            'phone' => 'Phone',
            'languages' => 'Contact person languages',
            'assets_ready' => 'Briefing and materials ready',
            'planning_meeting' => 'Can join a planning meeting',
            'feedback_session' => 'Can join the feedback session',
            'evening_presentation' => 'Can join the evening presentation',
        ];
        $rows = [];
        $answers = $application->answers ?? [];

        // Follow the form's order; unknown keys come last.
        foreach (array_merge(array_intersect_key($labels, $answers), $answers) as $key => $_) {
            if ($key === 'challenge_other') {
                continue; // Shown with its area, as "Other: …".
            }

            $value = $answers[$key];
            $value = $key === 'challenge_areas' ? implode(', ', ChallengeAreas::labels($value, $answers['challenge_other'] ?? null)) : (is_array($value) ? implode(', ', self::list($value)) : (is_scalar($value) ? (string) $value : ''));

            if (in_array($key, $checks, true)) {
                $value = in_array($value, ['1', 'true', 'yes'], true) ? 'Confirmed' : 'Not confirmed';
            }

            $rows[] = ['label' => $labels[$key] ?? Str::headline($key), 'value' => $value !== '' ? $value : 'Not supplied'];
        }

        return $rows;
    }

    private static function list(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, 'is_string')) : [];
    }
}
