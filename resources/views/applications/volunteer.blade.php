<x-application.form :definition="$definition" :started="$spamStartedToken" :token="$submissionToken ?? ''" label="Send volunteer application">
    <fieldset class="application-form__group">
        <legend>About you</legend>
        <div class="application-form__short-row">
            <x-application.field name="name" label="Your name" autocomplete="name" required maxlength="255" />
            <x-application.field name="email" label="Email address" type="email" autocomplete="email" required maxlength="255" />
        </div>
        <x-application.field name="phone" label="Mobile number" type="tel" autocomplete="tel" required maxlength="80" hint="Only for reaching you during selection and on the day itself, if email doesn't get through." />
        <x-application.choice-group name="roles" prefix="role" label="Which roles would you like?" hint="Choose one or more." :options="\App\Support\VolunteerRoles::options()" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>About your work</legend>
        <x-application.field name="portfolio" label="Examples of your work" type="url" required maxlength="2000" placeholder="www.example.com" hint="A portfolio, a channel, or an account you've run." />
        <x-application.field name="role_notes" label="Anything we should know for your role?" rows="3" maxlength="2000" hint="Equipment, tools or events you've covered. Please leave out health or other sensitive details." />
        <x-application.choice-group name="languages" prefix="language" label="Which languages can you post in?" hint="We post in English, Dutch and French." when="roles=social_media" :options="['English' => 'English', 'Dutch' => 'Dutch', 'French' => 'French']" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Availability</legend>
        <x-application.checkbox name="date_confirmed" id="date_confirmed" required :checked="in_array(old('date_confirmed'), ['1', 1, true], true)">I’m available on {{ $edition['dates'] }}.</x-application.checkbox>
        <x-edition-calendar :edition="$edition" :site="$site" :show-date="false" />
        <x-application.choice-group name="day_parts" prefix="day-part" label="When can you be there?" hint="Choose one or both." :options="\App\Support\VolunteerRoles::dayParts()" />
    </fieldset>
</x-application.form>
