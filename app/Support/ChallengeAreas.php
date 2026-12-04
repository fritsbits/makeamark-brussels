<?php

namespace App\Support;

/** The areas an organisation sees room for improvement in. Stored by key; "other" comes with a short text. */
class ChallengeAreas
{
    public const OTHER = 'other';

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'logo-design' => 'Logo design',
            'branding' => 'Branding',
            'social-media-toolkit' => 'Social media toolkit',
            'microsite-landing-page' => 'Microsite or landing page',
            'digital-concept' => 'Digital concept',
            'printed-materials' => 'Printed materials',
            'photography' => 'Photography',
            'video' => 'Video',
            'campaign' => 'Campaign',
            'advertising' => 'Advertising',
            'marketing-strategy' => 'Marketing strategy',
            'activation-ideas' => 'Activation or out-of-the-box ideas',
            self::OTHER => 'Other',
        ];
    }

    /** The areas chosen, as labels in catalogue order; "Other" carries the applicant's own words. Unknown keys stay readable. */
    public static function labels(mixed $areas, mixed $other = null): array
    {
        $areas = is_array($areas) ? array_values(array_filter($areas, 'is_string')) : [];
        $known = array_values(array_intersect(array_keys(self::options()), $areas));
        $labels = [];

        foreach (array_merge($known, array_diff($areas, $known)) as $key) {
            $label = self::options()[$key] ?? $key;
            $labels[] = $key === self::OTHER && is_string($other) && trim($other) !== '' ? $label.': '.trim($other) : $label;
        }

        return $labels;
    }
}
