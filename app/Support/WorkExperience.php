<?php

namespace App\Support;

/** The work-experience choices on the Maker form. Stored by key; "other" asks for a short text. */
class WorkExperience
{
    public const OTHER = 'other';

    /** @return array<string, string> label by key, in the order shown */
    public static function options(): array
    {
        return [
            'student' => 'Student or no professional experience',
            'internship' => 'Internship or traineeship',
            'less-than-2-years' => 'Less than 2 years',
            '2-5-years' => '2–5 years',
            '5-10-years' => '5–10 years',
            '10-20-years' => '10–20 years',
            'more-than-20-years' => 'More than 20 years',
            self::OTHER => 'Other',
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::options());
    }
}
