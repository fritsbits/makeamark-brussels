<?php

namespace App\Support;

use Illuminate\Support\Str;

/** The readable name and value of one stored application answer, shared by the admin, the CSV export and the print sheet. */
class AnswerLabels
{
    /** Answers saved as a tick box: shown as Yes or No. */
    public const CHECKS = ['brussels_eligibility', 'youth_brussels_eligibility', 'assets_ready', 'planning_meeting', 'feedback_session', 'evening_presentation', 'date_confirmed', 'full_commitment'];

    public static function label(string $key, string $audience): string
    {
        return match ($key) {
            'brussels_eligibility' => 'Supports people in Brussels (original confirmation)',
            'youth_brussels_eligibility' => 'Works with young people in Brussels',
            'organisation_languages' => 'Languages the organisation works in',
            'challenge_areas' => 'Areas for improvement',
            'challenge_other' => 'Areas for improvement (other)',
            'challenge' => 'Tell us more',
            'languages' => $audience === 'organisations' ? 'Languages the contact person works in' : 'Languages',
            'municipality' => 'Municipality / city',
            'postal_code' => 'Postal code',
            'roles' => 'Roles requested',
            'day_parts' => 'Can be there',
            'role_notes' => 'Notes for the role',
            'work_experience' => 'Work experience',
            'work_experience_other' => 'Work experience (other)',
            'meeting_slots' => 'Planning meeting slots',
            'meeting_availability' => 'Planning meeting availability (free text, earlier form)',
            'date_confirmed' => 'Available on the event date',
            'full_commitment' => 'Can join the full event and a planning meeting',
            'dutch' => 'Dutch level (1-5)',
            'english' => 'English level (1-5)',
            'french' => 'French level (1-5)',
            default => Str::ucfirst(Str::lower(Str::headline($key))),
        };
    }

    /** The choices a key stores, as label by key. Empty for free text. */
    public static function options(string $key): array
    {
        return match ($key) {
            'main_skills', 'backup_skills' => Skills::options(),
            'roles' => VolunteerRoles::options(),
            'day_parts' => VolunteerRoles::dayParts(),
            'work_experience' => WorkExperience::options(),
            'meeting_slots' => MeetingSlots::options(),
            default => [],
        };
    }

    /** Lists as their labels, so callers choose the separator; everything else as one string. */
    public static function items(string $key, mixed $value, array $answers): array
    {
        if ($key === 'challenge_areas') {
            return ChallengeAreas::labels($value, null);
        }

        $options = self::options($key);

        if (is_array($value)) {
            return array_values(array_map(fn ($item): string => (string) ($options[$item] ?? $item), array_filter($value, 'is_scalar')));
        }

        if (! is_scalar($value)) {
            return [];
        }

        $text = (string) ($options[$value] ?? $value);

        if (in_array($key, self::CHECKS, true)) {
            $text = in_array($text, ['1', 'true', 'yes'], true) ? 'Yes' : 'No';
        }

        return $text === '' ? [] : [$text];
    }
}
