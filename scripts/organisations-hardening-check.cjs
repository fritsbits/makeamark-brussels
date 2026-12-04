const stubTurnstile = require('./turnstile-stub.cjs');
const { chromium } = require('playwright');
const assert = require('node:assert/strict');

const base = process.env.BASE_URL || 'https://makeamark-southern-ocean.test';
const commitments = ['youth_brussels_eligibility', 'assets_ready', 'planning_meeting', 'feedback_session', 'evening_presentation'];
const fields = {
    organisation_name: ['input', 'text', true, 255],
    mission: ['textarea', 'textarea', true, 5000],
    website: ['input', 'text', false, 2000],
    social_media: ['textarea', 'textarea', false, 2000],
    challenge: ['textarea', 'textarea', false, 5000],
    // Conditional: it carries no native `required`, so a form without Other can still submit.
    challenge_other: ['input', 'text', false, 255],
    contact_name: ['input', 'text', true, 255],
    email: ['input', 'email', true, 255],
    phone: ['input', 'tel', true, 80],
};
const answers = {
    organisation_name: 'Équipe علي 山田 – browser fixture',
    mission: 'We support people in Brussels.',
    website: 'https://example.com',
    social_media: 'https://example.com/social',
    challenge: 'A clear identity and practical communication materials.',
    contact_name: 'Browser fixture',
    email: 'fixture@example.com',
    phone: '+32 123 45 67 89',
};
const button = page => page.getByRole('button', { name: 'Send organisation application' });
const ready = async page => {
    await page.goto(base + '/organisations');
    await page.waitForLoadState('networkidle');
    await page.evaluate(() => document.fonts.ready);
};
async function fill(page) {
    for (const [name, value] of Object.entries(answers)) await page.locator(`[name="${name}"]`).fill(value);
}
async function assertContract(page) {
    assert.equal(await page.locator('ui-checkbox[data-flux-checkbox]').count(), 34, 'eligibility 1 + organisation languages 3 + areas 13 + themes 10 + contact languages 3 + commitments 4');
    assert.equal(await page.locator('input[data-flux-control]').count(), 6);
    assert.equal(await page.locator('textarea[data-flux-textarea]').count(), 3);
    assert.equal(await page.locator('button[type=submit][data-flux-button]').count(), 1);
    for (const [name, [tag, type, required, maxLength]] of Object.entries(fields)) {
        const actual = await page.locator(`${tag}[name="${name}"]`).evaluate(el => ({ type: el.type, required: el.required, maxLength: el.maxLength }));
        assert.deepEqual(actual, { type, required, maxLength }, name + ' contract retained');
    }
    for (const name of commitments) {
        const control = page.locator(`ui-checkbox[name="${name}"]`);
        assert.equal(await control.getAttribute('value'), '1');
        assert.notEqual(await control.getAttribute('required'), null, name + ' remains required');
    }
    assert.deepEqual(await page.locator('ui-checkbox[name="languages[]"]').evaluateAll(controls => controls.map(el => ({ value: el.getAttribute('value'), required: el.hasAttribute('required') }))), [
        { value: 'English', required: false }, { value: 'Dutch', required: false }, { value: 'French', required: false },
    ]);
    assert.equal(await page.locator('input[name=_submission_token]').inputValue().then(value => value.length), 97, 'issued organisation replay token');
}

(async () => {
    const browser = await chromium.launch();
    const measurements = [];
    try {
        for (const width of [1440, 900, 720, 390, 320]) {
            const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width, height: 900 } });
            const page = await context.newPage();
            await stubTurnstile(page);
            page.setDefaultTimeout(15000);
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            let posts = 0;
            let serverErrorsAllowed = false;
            // Every potentially valid POST is intercepted. Only explicitly invalid email payloads reach Laravel.
            await page.route('**/organisations/apply', async route => {
                if (route.request().method() !== 'POST') return route.continue();
                posts++;
                const data = new URLSearchParams(route.request().postData());
                if (serverErrorsAllowed && data.get('email') === 'invalid') return route.continue();
                await route.fulfill({ status: 200, contentType: 'text/html', body: '<p>Browser check intercepted submission. No application saved.</p>' });
            });

            await ready(page);
            await assertContract(page);
            assert.equal(await page.locator('#languages').getAttribute('aria-describedby'), 'languages-error', 'hidden client error is excluded before validation');
            await fill(page);

            const english = page.locator('#language-0-control');
            await english.focus();
            await page.keyboard.press('Space');
            assert.equal(await english.getAttribute('aria-checked'), 'true');
            assert.deepEqual(await page.locator('form').evaluate(form => new FormData(form).getAll('languages[]')), ['English']);
            await page.keyboard.press('Space');
            assert.equal(await english.getAttribute('aria-checked'), 'false');

            await button(page).click();
            await page.waitForFunction(() => document.querySelectorAll('[data-summary-list] a').length === 8);
            assert.equal(posts, 0, 'required confirmations and choice groups block POST');
            assert.equal(await page.locator('#youth_brussels_eligibility-control').getAttribute('aria-invalid'), 'true');
            assert.equal(await page.locator('#challenge_areas-error').isVisible(), true, 'the area picker is required');
            assert.equal(await page.locator('#challenge_other').isVisible(), false, 'Other text stays hidden until Other is chosen');
            for (const name of commitments) await page.locator(`#${name}-control`).click();
            await button(page).click();
            assert.equal(posts, 0, 'choice groups still block POST when confirmations are ticked');
            assert.equal(await page.locator('#languages-error').isVisible(), true);
            assert.equal(await page.locator('[data-summary-list] a').count(), 3);

            // Areas: Other reveals a required short text with the same message the server uses.
            const other = page.locator('#challenge-area-12-control');
            await other.click();
            assert.equal(await page.locator('#challenge_other').isVisible(), true);
            assert.equal(await page.locator('#challenge_other').getAttribute('required'), null, 'conditional text has no native required');
            await button(page).click();
            assert.equal(await page.locator('#challenge_other-error').isVisible(), true);
            assert.equal((await page.locator('#challenge_other-error').innerText()).trim(), 'Tell us which other area you mean.');
            assert.equal(posts, 0, 'Other without text blocks POST');
            await other.click();
            assert.equal(await page.locator('#challenge_other').isVisible(), false, 'unticking Other hides the text again');
            assert.equal(await page.locator('#challenge_other-error').isVisible(), false, 'and clears its error');
            await page.locator('#challenge-area-0-control').click();
            assert.equal(await page.locator('#challenge_areas-error').isVisible(), false);

            await page.locator('#organisation-language-0-control').click();
            await english.focus();
            await page.keyboard.press('Space');
            await page.waitForFunction(() => document.querySelectorAll('[data-error-line]:not([hidden])').length === 0);
            assert.equal(await english.getAttribute('aria-invalid'), 'false');
            const formData = await page.locator('form').evaluate(form => [...new FormData(form)]);
            for (const [name, value] of Object.entries(answers)) assert.deepEqual(formData.filter(([key]) => key === name), [[name, value]]);
            for (const name of commitments) assert.deepEqual(formData.filter(([key]) => key === name), [[name, '1']]);
            assert.deepEqual(formData.filter(([key]) => key === 'languages[]'), [['languages[]', 'English']]);
            assert.deepEqual(formData.filter(([key]) => key === 'challenge_areas[]'), [['challenge_areas[]', 'logo-design']]);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0, 'no horizontal overflow');
            const brokenReferences = await page.evaluate(() => [...document.querySelectorAll('[aria-labelledby],[aria-describedby]')].flatMap(el => ['aria-labelledby', 'aria-describedby'].flatMap(attr => (el.getAttribute(attr) || '').split(/\s+/).filter(Boolean).filter(id => !document.getElementById(id)))));
            assert.deepEqual(brokenReferences, []);

            // Keep the original document available to inspect Alpine's busy state.
            await page.locator('form').evaluate(form => {
                form.addEventListener('submit', event => event.preventDefault(), { once: true });
                form.requestSubmit();
            });
            assert.equal(await page.locator('.application-form__submit').isDisabled(), true);
            assert.equal(await page.locator('.application-form__submit').getAttribute('aria-busy'), 'true');
            assert.equal(await page.getByRole('button', { name: 'Sending application…' }).count(), 1);
            assert.equal(await page.locator('form').evaluate(form => {
                let prevented = false;
                form.addEventListener('submit', event => { prevented = event.defaultPrevented; }, { once: true });
                form.requestSubmit();
                return prevented;
            }), true, 'duplicate submit prevented while busy');
            assert.equal(posts, 0);
            await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
            assert.equal(await button(page).isEnabled(), true);

            if (width === 390) {
                await ready(page);
                await page.locator('[name=organisation_name]').fill('Retained invalid fixture');
                await page.locator('[name=email]').fill('invalid');
                serverErrorsAllowed = true;
                // A native post skips the widget, so hand the server the stub's token once the form is old enough.
                await page.waitForTimeout(3200);
                await page.locator('[name="cf-turnstile-response"]').evaluate(input => { input.value = 'fixture-organisations'; });
                await Promise.all([
                    page.waitForURL('**/organisations#application'),
                    page.locator('form').evaluate(form => { form.noValidate = true; form.submit(); }),
                ]);
                await page.waitForLoadState('networkidle');
                assert.equal(await page.locator('[data-error-summary]:not([hidden])').count(), 1);
                await page.waitForFunction(() => document.activeElement === document.querySelector('[data-error-summary]'), null, { timeout: 5000 });
                assert.equal(await page.locator('[name=organisation_name]').inputValue(), 'Retained invalid fixture');
                assert.equal(await page.locator('[name=email]').inputValue(), 'invalid');
                assert.equal(await page.locator('[name=email]').getAttribute('aria-invalid'), 'true');
                for (const href of await page.locator('[data-error-summary] a').evaluateAll(links => links.map(link => link.getAttribute('href')))) assert.equal(await page.locator(href).count(), 1, 'summary target exists');
                await page.locator('[data-error-summary] a[href="#email"]').click();
                assert.equal(await page.locator('#email').evaluate(el => document.activeElement === el), true);
            }
            assert.deepEqual(errors, [], 'no page JavaScript errors');
            measurements.push({ width, overflow: 0, controls: 16, languages: ['English', 'Dutch', 'French'] });
            await context.close();
        }

        const nojs = await browser.newContext({ ignoreHTTPSErrors: true, javaScriptEnabled: false, viewport: { width: 390, height: 900 } });
        const staticPage = await nojs.newPage();
        await ready(staticPage);
        assert.equal(await staticPage.locator('#languages').getAttribute('aria-describedby'), 'languages-error', 'no-JS group excludes unused client error');
        assert.equal(await staticPage.locator('input[type=checkbox]').count(), 34);
        for (const name of commitments) {
            const control = staticPage.locator(`input[type=checkbox][name="${name}"]`);
            assert.equal(await control.isVisible(), true);
            assert.notEqual(await control.getAttribute('required'), null);
            await control.check();
        }
        const nativeLanguages = staticPage.locator('input[type=checkbox][name="languages[]"]');
        assert.equal(await nativeLanguages.count(), 3);
        assert.deepEqual(await nativeLanguages.evaluateAll(controls => controls.map(el => el.required)), [false, false, false]);
        await nativeLanguages.first().check();
        const nativeAreas = staticPage.locator('input[type=checkbox][name="challenge_areas[]"]');
        assert.equal(await nativeAreas.count(), 13);
        assert.deepEqual(await nativeAreas.evaluateAll(controls => controls.map(el => el.required)), Array(13).fill(false));
        assert.equal(await staticPage.locator('input[name=challenge_other]').isVisible(), true, 'without JavaScript the Other text stays reachable');
        assert.equal(await staticPage.locator('input[name=challenge_other]').getAttribute('required'), null);
        await nativeAreas.first().check();
        const staticData = await staticPage.locator('form').evaluate(form => [...new FormData(form)]);
        for (const name of commitments) assert.deepEqual(staticData.filter(([key]) => key === name), [[name, '1']]);
        assert.deepEqual(staticData.filter(([key]) => key === 'languages[]'), [['languages[]', 'English']]);
        assert.deepEqual(staticData.filter(([key]) => key === 'challenge_areas[]'), [['challenge_areas[]', 'logo-design']]);
        assert.equal(await button(staticPage).isEnabled(), true);
        assert.equal(await staticPage.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0);
        if (await staticPage.locator('[data-application-verification]').getAttribute('data-enabled') === 'true') assert.match(await staticPage.locator('noscript:has(a[href^="mailto:"])').textContent(), /This form needs JavaScript for spam protection/);
        await nojs.close();

        const contrast = await browser.newContext({ ignoreHTTPSErrors: true, forcedColors: 'active', viewport: { width: 720, height: 900 } });
        const contrastPage = await contrast.newPage();
        await ready(contrastPage);
        await contrastPage.locator('#language-0-control').focus();
        await contrastPage.keyboard.press('Space');
        assert.equal(await contrastPage.locator('#language-0-control').getAttribute('aria-checked'), 'true');
        assert.equal(await contrastPage.evaluate(() => document.documentElement.scrollWidth - innerWidth), 0);
        assert.ok(await contrastPage.locator('#language-0').evaluate(el => parseFloat(getComputedStyle(el.querySelector('label')).borderTopWidth) >= 1));
        await contrast.close();
        console.log(JSON.stringify({ passed: true, widths: measurements, checks: ['Flux controls and field contract', 'keyboard and FormData', 'required confirmations, one-or-more languages and challenge areas, conditional Other text', 'linked inline server errors and retained draft', 'busy/duplicate/pageshow', 'no-JS native fallback', 'forced colors'], screenshots: 0, validApplicationsCreated: 0 }, null, 2));
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
