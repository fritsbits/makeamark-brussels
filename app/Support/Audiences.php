<?php

namespace App\Support;

use App\Rules\NoLinksInPersonName;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** The applicant audiences, keyed by URL slug. Unknown slugs fail loudly instead of falling into another audience's branch. */
class Audiences
{
    /** @return array<string, Audience> */
    public static function all(): array
    {
        static $audiences;

        return $audiences ??= collect([self::makers(), self::organisations(), self::volunteers()])
            ->keyBy('slug')->all();
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    public static function find(string $slug): Audience
    {
        return self::all()[$slug] ?? throw new InvalidArgumentException("Unknown audience [{$slug}].");
    }

    /** Fallbacks so no rule ever surfaces Laravel's default wording with a raw field name. */
    private static function commonMessages(): array
    {
        return [
            'required' => 'This answer is needed before you can send.',
            'accepted' => 'Tick this box to continue.',
            'string' => 'Check this answer and try again.',
            'array' => 'Choose from the options shown.',
            'list' => 'Choose from the options shown.',
            'distinct' => 'Choose each option only once.',
            'in' => 'Choose from the options shown.',
            'email' => 'That email looks incomplete. Check it has a name, an @ and a domain, like sam@example.com.',
            'url' => 'Add the platform too, like instagram.com/yourname, or a website address.',
            'regex' => 'That number looks too short. Add at least 8 digits, with the country code if it is not Belgian, like +32 470 12 34 56.',
            'max' => 'Keep this answer under :max characters.',
            'min' => 'Choose at least :min option.',
            'email.email' => 'That email looks incomplete. Check it has a name, an @ and a domain, like sam@example.com.',
            'phone.regex' => 'That number looks too short. Add at least 8 digits, with the country code if it is not Belgian, like +32 470 12 34 56.',
            'portfolio.url' => 'Add the platform too, like instagram.com/yourname, or a website address.',
            'website.url' => 'Add the platform too, like instagram.com/yourname, or a website address.',
        ];
    }

    private static function makers(): Audience
    {
        $skills = array_keys(Skills::options());

        return new Audience(
            slug: 'makers',
            noun: 'Maker',
            nameField: 'name',
            pageTitle: 'For Makers',
            pageDescription: 'Learn what to expect when you volunteer as a Maker for the Make a Mark Brussels 2027 edition.',
            receiptThanks: 'Thanks for putting your hand up.',
            reviewFocus: 'your skills and availability',
            fields: [
                'name' => 255, 'email' => 255, 'phone' => 80, 'motivation' => 5000, 'referral' => 1000,
                'postal_code' => 20, 'municipality' => 120,
                'dutch' => 255, 'english' => 255, 'french' => 255, 'other_languages' => 1000,
                'portfolio' => 2000, 'social_media' => 2000,
                'other_skills' => 3000, 'team_preferences' => 2000,
                'work_experience' => 40, 'work_experience_other' => 255,
            ],
            checkboxes: ['date_confirmed', 'full_commitment'],
            lists: ['themes' => 10, 'main_skills' => count($skills), 'backup_skills' => count($skills), 'meeting_slots' => count(MeetingSlots::keys())],
            rules: fn (array $input): array => [
                'email' => ['required', 'email:rfc', 'max:255'],
                'name' => ['required', 'string', 'max:255', new NoLinksInPersonName],
                'phone' => ['required', 'string', 'max:80', 'regex:/^(?:\D*\d){8}/'],
                'postal_code' => ['required', 'string', 'max:20'],
                'municipality' => ['required', 'string', 'max:120'],
                'work_experience' => ['required', 'string', Rule::in(WorkExperience::keys())],
                'work_experience_other' => [Rule::excludeIf(($input['work_experience'] ?? null) !== WorkExperience::OTHER), 'required', 'string', 'max:255'],
                'motivation' => ['required', 'string', 'max:5000'],
                'referral' => ['nullable', 'string', 'max:1000'],
                'dutch' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
                'english' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
                'french' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
                'other_languages' => ['nullable', 'string', 'max:1000'],
                'portfolio' => ['required', 'url:http,https', 'max:2000'],
                'social_media' => ['nullable', 'string', 'max:2000'],
                'main_skills' => ['required', 'array', 'list', 'min:1', 'max:'.count($skills)],
                'main_skills.*' => ['bail', 'string', 'distinct', Rule::in($skills)],
                'backup_skills' => ['sometimes', 'array', 'list', 'max:'.count($skills)],
                'backup_skills.*' => ['bail', 'string', 'distinct', Rule::in($skills)],
                'other_skills' => ['nullable', 'string', 'max:3000'],
                'team_preferences' => ['nullable', 'string', 'max:2000'],
                'themes' => ['sometimes', 'array', 'max:10'],
                'themes.*' => ['string', 'distinct', Rule::in(Themes::all())],
                'date_confirmed' => ['accepted'],
                'meeting_slots' => ['required', 'array', 'list', 'min:1', 'max:'.count(MeetingSlots::keys())],
                'meeting_slots.*' => ['bail', 'string', 'distinct', Rule::in(MeetingSlots::keys())],
                'full_commitment' => ['accepted'],
            ],
            messages: [
                ...self::commonMessages(),
                'name.required' => 'Tell us your name.',
                'name.max' => 'Keep your name under :max characters.',
                'email.required' => 'Add your email address.',
                'phone.required' => 'Add a mobile number we can reach you on.',
                'postal_code.required' => 'Add your postal code.',
                'municipality.required' => 'Tell us which municipality or city you live in.',
                'motivation.required' => 'Tell us why you would like to take part.',
                'portfolio.required' => 'Add a link to your portfolio or examples of your work.',
                'main_skills.required' => 'Choose at least one main skill.',
                'main_skills.min' => 'Choose at least one main skill.',
                'main_skills.*.in' => 'Choose main skills from the list.',
                'backup_skills.*.in' => 'Choose backup skills from the list.',
                'dutch.in' => 'Choose a Dutch level from the list.',
                'english.in' => 'Choose an English level from the list.',
                'french.in' => 'Choose a French level from the list.',
                'date_confirmed.accepted' => 'Please confirm you are available on the event date.',
                'work_experience.required' => 'Choose the option that best describes your work experience.',
                'work_experience.in' => 'Choose your work experience from the list.',
                'work_experience_other.required' => 'Describe your work experience in a few words.',
                'work_experience_other.max' => 'Keep this under :max characters.',
                'meeting_slots.required' => 'Choose at least one time of day for the planning meeting.',
                'meeting_slots.min' => 'Choose at least one time of day for the planning meeting.',
                'meeting_slots.*.in' => 'Choose planning meeting times from the list.',
                'full_commitment.accepted' => 'Tick this if you can take part for the full event and join a planning meeting.',
            ],
            attributes: [
                'name' => 'name', 'email' => 'email address', 'phone' => 'mobile number', 'postal_code' => 'postal code',
                'municipality' => 'municipality', 'motivation' => 'motivation', 'portfolio' => 'portfolio',
                'work_experience' => 'work experience', 'work_experience_other' => 'work experience',
                'meeting_slots' => 'planning meeting time',
            ],
            urlFields: ['portfolio'],
            secretKey: 'maker_submission_secret',
            legacyTokens: true,
        );
    }

    private static function organisations(): Audience
    {
        $areas = array_keys(ChallengeAreas::options());

        return new Audience(
            slug: 'organisations',
            noun: 'organisation',
            nameField: 'contact_name',
            pageTitle: 'For social organisations',
            pageDescription: 'Learn how your Brussels social organisation can bring a communication, design, or digital challenge to Make a Mark.',
            receiptThanks: 'Thanks for bringing your challenge.',
            reviewFocus: 'your organisation and challenge',
            fields: [
                'organisation_name' => 255, 'email' => 255, 'mission' => 5000,
                'social_media' => 2000, 'website' => 2000, 'challenge' => 5000, 'challenge_other' => 255,
                'contact_name' => 255, 'phone' => 80,
            ],
            checkboxes: ['youth_brussels_eligibility', 'assets_ready', 'planning_meeting', 'feedback_session', 'evening_presentation'],
            lists: ['organisation_languages' => 3, 'languages' => 3, 'themes' => 10, 'challenge_areas' => count($areas)],
            rules: fn (array $input): array => [
                'email' => ['required', 'email:rfc', 'max:255'],
                'organisation_name' => ['required', 'string', 'max:255'],
                'youth_brussels_eligibility' => ['accepted'],
                'mission' => ['required', 'string', 'max:5000'],
                'social_media' => ['nullable', 'string', 'max:2000'],
                'website' => ['nullable', 'url:http,https', 'max:2000'],
                'challenge_areas' => ['required', 'array', 'list', 'min:1', 'max:'.count($areas)],
                'challenge_areas.*' => ['bail', 'string', 'distinct', Rule::in($areas)],
                // Text left behind after unticking Other is not an answer: `exclude` keeps it out of the saved answers.
                'challenge_other' => in_array(ChallengeAreas::OTHER, (array) ($input['challenge_areas'] ?? []), true)
                    ? ['required', 'string', 'max:255']
                    : ['exclude'],
                'challenge' => ['nullable', 'string', 'max:5000'],
                'contact_name' => ['required', 'string', 'max:255', new NoLinksInPersonName],
                'phone' => ['required', 'string', 'max:80', 'regex:/^(?:\D*\d){8}/'],
                'themes' => ['sometimes', 'array', 'max:10'],
                'themes.*' => ['string', 'distinct', Rule::in(Themes::all())],
                'organisation_languages' => ['required', 'array', 'min:1', 'max:3'],
                'organisation_languages.*' => ['string', 'distinct', Rule::in(['English', 'Dutch', 'French'])],
                'languages' => ['required', 'array', 'min:1', 'max:3'],
                'languages.*' => ['string', 'distinct', Rule::in(['English', 'Dutch', 'French'])],
                'assets_ready' => ['accepted'],
                'planning_meeting' => ['accepted'],
                'feedback_session' => ['accepted'],
                'evening_presentation' => ['accepted'],
            ],
            messages: [
                ...self::commonMessages(),
                'organisation_name.required' => 'Tell us your organisation’s name.',
                'organisation_name.max' => 'Keep the organisation name under :max characters.',
                'youth_brussels_eligibility.accepted' => 'Make a Mark is for organisations that work with young people in Brussels. Tick this if that’s you.',
                'mission.required' => 'Tell us what your organisation’s mission is.',
                'challenge_areas.required' => 'Choose at least one area where you see room for improvement.',
                'challenge_areas.min' => 'Choose at least one area where you see room for improvement.',
                'challenge_other.required' => 'Tell us which other area you mean.',
                'contact_name.required' => 'Tell us who we should contact.',
                'contact_name.max' => 'Keep the contact name under :max characters.',
                'email.required' => 'Add an email address we can reach you on.',
                'phone.required' => 'Add a phone number we can reach you on.',
                'organisation_languages.required' => 'Choose at least one language your organisation works in.',
                'organisation_languages.min' => 'Choose at least one language your organisation works in.',
                'languages.required' => 'Choose at least one language your contact person can work in.',
                'languages.min' => 'Choose at least one language your contact person can work in.',
                'assets_ready.accepted' => 'Tick this if you can give Makers the information and materials they need.',
                'planning_meeting.accepted' => 'Tick this if you can join a planning meeting.',
                'feedback_session.accepted' => 'Tick this if you can take part in a feedback session during the make-a-thon.',
                'evening_presentation.accepted' => 'Tick this if you can present the work in the evening.',
            ],
            attributes: [
                'organisation_name' => 'organisation name', 'email' => 'email address', 'phone' => 'phone number',
                'contact_name' => 'contact name', 'website' => 'website', 'mission' => 'mission', 'challenge' => 'challenge',
            ],
            urlFields: ['website'],
            secretKey: 'organisation_submission_secret',
        );
    }

    private static function volunteers(): Audience
    {
        return new Audience(
            slug: 'volunteers',
            noun: 'volunteer',
            nameField: 'name',
            pageTitle: 'For volunteers',
            pageDescription: 'Photograph, film or run social media for the Make a Mark Brussels 2027 edition.',
            receiptThanks: 'Thanks for offering to capture the day.',
            reviewFocus: 'your work and availability',
            fields: ['name' => 255, 'email' => 255, 'phone' => 80, 'portfolio' => 2000, 'role_notes' => 2000],
            checkboxes: ['date_confirmed'],
            lists: ['roles' => 3, 'languages' => 3, 'day_parts' => 2],
            rules: function (array $input): array {
                // Languages only matter for posting on social media; drop them for the other roles.
                $posts = is_array($input['roles'] ?? null) && in_array('social_media', $input['roles'], true);

                return [
                    'email' => ['required', 'email:rfc', 'max:255'],
                    'name' => ['required', 'string', 'max:255', new NoLinksInPersonName],
                    'phone' => ['required', 'string', 'max:80', 'regex:/^(?:\D*\d){8}/'],
                    'roles' => ['required', 'array', 'min:1', 'max:3'],
                    'roles.*' => ['string', 'distinct', Rule::in(array_keys(VolunteerRoles::options()))],
                    'portfolio' => ['required', 'url:http,https', 'max:2000'],
                    'role_notes' => ['nullable', 'string', 'max:2000'],
                    'languages' => [Rule::excludeIf(! $posts), 'required', 'array', 'min:1', 'max:3'],
                    'languages.*' => [Rule::excludeIf(! $posts), 'string', 'distinct', Rule::in(['English', 'Dutch', 'French'])],
                    'date_confirmed' => ['accepted'],
                    'day_parts' => ['required', 'array', 'min:1', 'max:2'],
                    'day_parts.*' => ['string', 'distinct', Rule::in(array_keys(VolunteerRoles::dayParts()))],
                ];
            },
            messages: [
                ...self::commonMessages(),
                'name.required' => 'Tell us your name.',
                'name.max' => 'Keep your name under :max characters.',
                'email.required' => 'Add your email address.',
                'phone.required' => 'Add a mobile number we can reach you on.',
                'roles.required' => 'Choose at least one role.',
                'roles.min' => 'Choose at least one role.',
                'portfolio.required' => 'Add a link to examples of your work, like instagram.com/yourname or a website.',
                'languages.required' => 'Choose at least one language you can post in.',
                'languages.min' => 'Choose at least one language you can post in.',
                'day_parts.required' => 'Choose when you can be there: daytime, evening or both.',
                'day_parts.min' => 'Choose when you can be there: daytime, evening or both.',
                'date_confirmed.accepted' => 'Please confirm you are available on the event date.',
            ],
            attributes: [
                'name' => 'name', 'email' => 'email address', 'phone' => 'mobile number', 'portfolio' => 'examples of your work',
                'role_notes' => 'notes',
            ],
            urlFields: ['portfolio'],
            secretKey: 'volunteer_submission_secret',
            followsEditionStatus: false,
        );
    }
}
