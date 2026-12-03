// Run against this worktree's isolated local server, with `php artisan admin:preview` prepared.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const root = path.join(__dirname, '..');
const base = process.env.BASE_URL || 'http://127.0.0.1:8127';
assert(['localhost', '127.0.0.1'].includes(new URL(base).hostname), 'Local isolated server only.');
assert.equal(process.env.DB_DATABASE, '/tmp/makeamark-calendar.sqlite', 'Use the isolated calendar test database.');
assert.equal(process.env.MAIL_MAILER, 'log', 'Browser checks must not send email.');
const out = process.env.OUT_DIR || '/tmp/makeamark-calendar-check';
fs.mkdirSync(out, { recursive: true });
const credentials = JSON.parse(fs.readFileSync(path.join(root, 'storage/app/private/admin-preview.json'), 'utf8'));

(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1440, height: 1000 } });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    try {
        // Public opening rules remain unchanged.
        await page.goto(base + '/makers');
        assert.equal(await page.locator('[data-edition-calendar]').count(), 0);
        await page.goto(base + '/admin/login');
        await page.getByLabel(/Email address/).fill(credentials.email);
        await page.getByLabel(/Password/).fill(credentials.password);
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();
        await page.waitForURL('**/admin/organisations');

        for (const audience of ['makers', 'organisations', 'volunteers']) {
            await page.goto(base + '/' + audience);
            await page.waitForFunction(() => !!window.Alpine);
            const calendar = page.locator('[data-edition-calendar]');
            assert.equal(await calendar.count(), 1);
            assert.equal(await calendar.getByRole('link', { name: 'Download calendar file (.ics)' }).isVisible(), false);
            assert.equal(await calendar.locator('.edition-calendar__date').count(), audience === 'organisations' ? 1 : 0);
            await page.evaluate(() => {
                window.calendarSubmitCount = 0;
                document.querySelector('.application-form').addEventListener('submit', () => window.calendarSubmitCount++);
            });
            const toggle = calendar.getByRole('button', { name: 'Save the date' });
            await toggle.focus();
            await toggle.press('Enter');
            const menu = page.locator('[data-flux-menu]:visible');
            await menu.waitFor();
            assert.equal(await menu.locator('a').count(), 4);
            const google = new URL(await menu.getByRole('menuitem', { name: 'Google Calendar', exact: true }).getAttribute('href'));
            assert.equal(google.searchParams.get('dates'), '20270313/20270314');
            await page.keyboard.press('ArrowDown');
            await page.waitForFunction(() => document.activeElement?.getAttribute('role') === 'menuitem');
            await page.keyboard.press('Escape');
            await menu.waitFor({ state: 'hidden' });
            assert.equal(await menu.count(), 0);
            assert.equal(await toggle.evaluate(el => el === document.activeElement), true);
            assert.equal(await page.evaluate(() => window.calendarSubmitCount), 0);
            if (audience !== 'organisations') {
                assert.equal(await page.locator('ui-checkbox[name=date_confirmed]').evaluate(el => !!el.checked), false);
            }
        }

        await page.goto(base + '/makers#date_confirmed');
        const group = page.locator('.application-form__group').filter({ has: page.locator('[data-edition-calendar]') });
        await group.screenshot({ path: path.join(out, 'maker-calendar-desktop.png') });
        await page.setViewportSize({ width: 390, height: 844 });
        await group.screenshot({ path: path.join(out, 'maker-calendar-mobile.png') });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
        assert.equal(overflow, false);
        const toggle = page.locator('[data-edition-calendar]').getByRole('button', { name: 'Save the date' });
        await toggle.click();
        const menuBounds = await page.locator('[data-flux-menu]:visible').boundingBox();
        assert.ok(menuBounds.x >= 0 && menuBounds.x + menuBounds.width <= 391);
        const downloadPromise = page.waitForEvent('download');
        await page.getByRole('menuitem', { name: 'Apple or other calendar (.ics)', exact: true }).click();
        const download = await downloadPromise;
        assert.equal(download.suggestedFilename(), 'make-a-mark-brussels-2027.ics');
        const ics = fs.readFileSync(await download.path(), 'utf8');
        assert.match(ics, /DTSTART;VALUE=DATE:20270313/);
        assert.match(ics, /DTEND;VALUE=DATE:20270314/);

        // A real local volunteer submission proves that the new actions do not block receipt delivery.
        await page.goto(base + '/volunteers#application');
        await page.locator('input[name=name]').fill('Calendar Browser Test');
        await page.locator('input[name=email]').fill('calendar-browser@example.invalid');
        await page.locator('input[name=phone]').fill('0470000000');
        await page.locator('input[name=portfolio]').fill('https://example.com/work');
        await page.locator('ui-checkbox[name="roles[]"][value=photographer]').click();
        await page.locator('ui-checkbox[name=date_confirmed]').click();
        await page.locator('ui-checkbox[name="day_parts[]"][value=daytime]').click();
        await page.waitForTimeout(3200); // Signed anti-spam minimum fill time.
        await page.getByRole('button', { name: 'Send volunteer application', exact: true }).click();
        await page.getByRole('heading', { name: 'Application received.', exact: true }).waitFor();
        assert.equal(await page.locator('[data-edition-calendar]').count(), 1);
        assert.equal(await page.locator('.application-form').count(), 0);

        const mail = spawnSync('php', ['-r', "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo (new App\\Mail\\ApplicationReceived('Calendar Browser Test', 'volunteers', 2027))->render();"], { cwd: root, encoding: 'utf8', env: { ...process.env, APP_URL: base } });
        assert.equal(mail.status, 0, 'Email render failed.');
        await page.setContent(mail.stdout);
        assert.equal(await page.locator('a').count(), 4);
        assert.match(await page.locator('body').innerText(), /Saturday 13 March 2027/);
        assert.deepEqual(errors, []);

        const noJs = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
        const fallback = await noJs.newPage();
        await fallback.goto(base + '/volunteers#application');
        const link = fallback.getByRole('link', { name: 'Download calendar file (.ics)' });
        assert.equal(await link.isVisible(), true);
        assert.equal(await fallback.locator('.edition-calendar__enhanced').isVisible(), false);
        await noJs.close();

        console.log(JSON.stringify({ passed: true, url: base, checks: ['three application forms', 'public closed state preserved', 'keyboard menu and focus return', 'no accidental submit or availability change', 'mobile layout/menu bounds', 'actual ICS download', 'real local volunteer receipt', 'receipt email render', 'no-JS fallback', 'no browser errors'], screenshots: out }));
    } finally {
        // Delete only this script's synthetic submission from the isolated database.
        spawnSync('php', ['-r', "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); App\\Models\\Application::where('email', 'calendar-browser@example.invalid')->delete();"], { cwd: root, env: process.env });
        await browser.close();
    }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
