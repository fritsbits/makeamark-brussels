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
        <flux:text class="application-form__hint">For example, a visual identity, campaign, digital concept, communications strategy or social media assets.</flux:text>
        <x-application.field name="challenge" label="What would you like Makers to help you work on?" rows="6" required maxlength="5000" />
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
        @if (filled($edition['planningMeetings'] ?? null))
            <flux:text class="application-form__hint">Planning meetings: {{ $edition['planningMeetings'] }}</flux:text>
        @endif
        <flux:text class="application-form__hint">Please confirm that your organisation can take part in these steps if selected.</flux:text>
        <x-edition-calendar :edition="$edition" :site="$site" />
        @foreach ([
            'assets_ready' => 'We can provide Makers with the information and materials they need to work on our challenge.',
            'planning_meeting' => 'We can join a planning meeting before the event.',
            'feedback_session' => 'We can take part in a feedback session during the make-a-thon.',
            'evening_presentation' => 'We can present the work in the evening.',
        ] as $key => $commitment)
            <x-application.checkbox :name="$key" :id="$key" required :checked="in_array(old($key), ['1', 1, true], true)">{{ $commitment }}</x-application.checkbox>
        @endforeach
    </fieldset>
</x-application.form>
