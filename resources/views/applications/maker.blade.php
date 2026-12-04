<x-application.form :definition="$definition" :started="$spamStartedToken" :token="$submissionToken ?? ''" label="Send Maker application" draft>
    <fieldset class="application-form__group">
        <legend>About you</legend>
        <div class="application-form__short-row">
            <x-application.field name="name" label="Your name" autocomplete="name" required maxlength="255" />
            <x-application.field name="email" label="Email address" type="email" autocomplete="email" required maxlength="255" />
        </div>
        <x-application.field name="phone" label="Mobile number" type="tel" autocomplete="tel" required maxlength="80" hint="Only for reaching you during selection and on the day itself, if email doesn't get through." />
        <div class="application-form__short-row">
            <x-application.field name="postal_code" label="Postal code" autocomplete="postal-code" required maxlength="20" />
            <x-application.field name="municipality" label="Municipality / city" autocomplete="address-level2" required maxlength="120" />
        </div>
        <x-application.radio-group name="work_experience" prefix="work-experience" label="What is your work experience?" :options="\App\Support\WorkExperience::options()" />
        <div class="application-form__other" data-when="work_experience=other">
            <x-application.field name="work_experience_other" label="Describe your work experience" required maxlength="255" />
        </div>
        <x-application.field name="motivation" label="Why would you like to take part?" rows="4" required maxlength="5000" />
        <x-application.field name="referral" label="Where did you hear about Make a Mark?" maxlength="1000" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Languages</legend>
        <flux:text class="application-form__hint">Choose an optional level from 1 (beginner) to 5 (fluent).</flux:text>
        <div class="application-form__language-row">
            @foreach (['dutch' => 'Dutch', 'english' => 'English', 'french' => 'French'] as $key => $language)
                @php $previousLevel = is_scalar(old($key)) ? (string) old($key) : ''; @endphp
                <x-application.field :name="$key" :label="$language" type="select">
                    <flux:select.option value="" :selected="$previousLevel === ''">Choose a level</flux:select.option>
                    @foreach (range(1, 5) as $level)
                        <flux:select.option :value="$level" :selected="$previousLevel === (string) $level">{{ $level }}{{ $level === 1 ? ' · beginner' : ($level === 5 ? ' · fluent' : '') }}</flux:select.option>
                    @endforeach
                </x-application.field>
            @endforeach
        </div>
        <x-application.field name="other_languages" label="Other languages" maxlength="1000" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>About your work</legend>
        <x-application.field name="portfolio" label="Portfolio or examples of your work" type="url" required maxlength="2000" placeholder="www.example.com" />
        <x-application.field name="social_media" label="Social media links" rows="2" maxlength="2000" />
        <x-application.choice-group name="main_skills" prefix="main-skill" label="What are your main skills?" :options="\App\Support\Skills::options()" hint="Choose at least one." />
        <x-application.choice-group name="backup_skills" prefix="backup-skill" label="What are your backup skills?" :options="\App\Support\Skills::options()" :required="false" />
        <x-application.field name="other_skills" label="Other skills" rows="2" maxlength="3000" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Preferences</legend>
        <x-application.field name="team_preferences" label="Team preferences or anything that would help us match you" rows="2" maxlength="2000" />
        <x-application.theme-group label="Are there social themes you would be especially interested in?" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Practical details</legend>
        @if (filled($edition['planningMeetings'] ?? null))
            <flux:text class="application-form__hint">Planning meetings: {{ $edition['planningMeetings'] }}</flux:text>
        @endif
        <x-application.checkbox name="date_confirmed" id="date_confirmed" required :checked="in_array(old('date_confirmed'), ['1', 1, true], true)">I’m available on {{ $edition['dates'] }}.</x-application.checkbox>
        <x-edition-calendar :edition="$edition" :site="$site" :show-date="false" />
        <x-application.choice-group name="meeting_slots" prefix="meeting-slot" label="What time of day are you available to meet for your pre-event planning meeting during the week of 15-19 February 2027? We’ll do our best!" :options="\App\Support\MeetingSlots::options()" />
        <x-application.checkbox name="full_commitment" id="full_commitment" required :checked="in_array(old('full_commitment'), ['1', 1, true], true)">If selected, I can take part for the full event and join a planning meeting.</x-application.checkbox>
    </fieldset>
</x-application.form>
