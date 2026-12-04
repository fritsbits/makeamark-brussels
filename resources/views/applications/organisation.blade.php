<x-application.form :definition="$definition" :started="$spamStartedToken" :token="$submissionToken ?? ''" label="Send organisation application" draft>
    <fieldset class="application-form__group">
        <legend>About the organisation</legend>
        <x-application.field name="organisation_name" label="Organisation name" autocomplete="organization" required maxlength="255" />
        <x-application.checkbox name="youth_brussels_eligibility" id="youth_brussels_eligibility" required :checked="in_array(old('youth_brussels_eligibility'), ['1', 1, true], true)">We work with young people in Brussels.</x-application.checkbox>
        <x-application.field name="mission" label="What is your organisation's mission?" rows="4" required maxlength="5000" />
        <x-application.field name="website" label="Website" type="url" maxlength="2000" placeholder="www.example.com" />
        <x-application.field name="social_media" label="Social media links" rows="2" maxlength="2000" />
        <x-application.language-group name="organisation_languages" prefix="organisation-language" label="Which languages does your organisation work in?" hint="The languages your team uses day to day. We use them to match you with Makers who share them." />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Your challenge</legend>
        <x-application.choice-group name="challenge_areas" prefix="challenge-area" label="In which of these areas do you see room for improvement?" hint="Choose all that apply." :options="\App\Support\ChallengeAreas::options()" />
        <x-application.field name="challenge_other" label="Which other area?" required maxlength="255" when="challenge_areas=other" />
        <x-application.field name="challenge" label="Tell us more" rows="6" maxlength="5000" hint="What would you like Makers to help you work on? Optional." />
        <x-application.theme-group label="Within your work with young people, which themes does your work address?" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Contact</legend>
        <div class="application-form__short-row">
            <x-application.field name="contact_name" label="Contact name" autocomplete="name" required maxlength="255" />
            <x-application.field name="email" label="Email address" type="email" autocomplete="email" required maxlength="255" />
        </div>
        <x-application.field name="phone" label="Phone number" type="tel" autocomplete="tel" required maxlength="80" />
        <x-application.language-group name="languages" prefix="language" label="Which languages can your contact person work in?" />
    </fieldset>

    <fieldset class="application-form__group">
        <legend>Time commitment</legend>
        <flux:text class="application-form__hint">Please confirm that your organisation can take part in these steps if selected.</flux:text>
        <x-edition-calendar :edition="$edition" :site="$site" />
        <x-application.checkbox name="assets_ready" id="assets_ready" required :checked="in_array(old('assets_ready'), ['1', 1, true], true)">We can provide Makers with the information and materials they need to work on our challenge.</x-application.checkbox>
        <x-application.checkbox name="planning_meeting" id="planning_meeting" required :checked="in_array(old('planning_meeting'), ['1', 1, true], true)">We can join a planning meeting in the week of <strong>15-19 February (between 18:30 and 21:00)</strong> to meet and brief the team of Makers before the event.</x-application.checkbox>
        <x-application.checkbox name="feedback_session" id="feedback_session" required :checked="in_array(old('feedback_session'), ['1', 1, true], true)">We can take part in a feedback session at <strong>13:00</strong> during the make-a-thon on <strong>{{ $edition['dates'] }}</strong>.</x-application.checkbox>
        <x-application.checkbox name="evening_presentation" id="evening_presentation" required :checked="in_array(old('evening_presentation'), ['1', 1, true], true)">We can be present in the evening on <strong>{{ $edition['dates'] }}</strong> when the teams present their work (<strong>starts at 19:00</strong>).</x-application.checkbox>
    </fieldset>
</x-application.form>
