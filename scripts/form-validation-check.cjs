const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const path = require('node:path');

const base = process.env.BASE_URL || 'http://127.0.0.1:8058';
assert(['localhost', '127.0.0.1'].includes(new URL(base).hostname), 'Use an isolated local app.');
const prefix = `browser-${randomBytes(8).toString('hex')}`;
function fixture(action) {
    const result = spawnSync('php', [path.join(__dirname, 'admin-browser-fixtures.php')], {
        input: JSON.stringify({ action, prefix }), encoding: 'utf8',
    });
    assert.equal(result.status, 0, 'Local fixture setup/cleanup failed.');
    return JSON.parse(result.stdout);
}

(async () => {
    const accounts = fixture('create').accounts;
    let browser;
    try {
        browser = await chromium.launch();
        for (const width of [1280, 390]) {
            const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width, height: 900 } });
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.goto(`${base}/admin/login`);
            await page.getByLabel(/Email address/).fill(accounts.admin.email);
            await page.getByLabel(/Password/).fill(accounts.admin.password);
            await page.getByRole('button', { name: 'Sign in', exact: true }).click();
            await page.waitForURL('**/admin/organisations');
            await page.goto(`${base}/volunteers`);
            await page.waitForFunction(() => document.querySelector('.application-form')?.noValidate === true);
            await page.route('**/volunteers/apply', route => route.abort());

            const social = page.locator('ui-checkbox[name="roles[]"][value="social_media"]');
            const summary = page.locator('[data-error-summary]');
            const links = summary.locator('[data-summary-list] a');
            const send = page.locator('.application-form button[type=submit]');
            await page.locator('ui-checkbox[name="roles[]"][value="photographer"]').click();
            await social.click();
            await send.click();
            const count = await links.count();
            assert(await page.locator('#languages-error').isVisible());
            await social.click();
            assert(await page.locator('#languages').isHidden());
            assert.equal(await summary.locator('a[href="#languages"]').count(), 0, 'Hidden languages must leave the summary immediately.');
            assert.equal(await links.count(), count - 1, 'Keep the other errors.');
            assert.equal(await summary.locator('[data-summary-title]').innerText(), `${count - 1} answers need a look before you send.`);

            for (const [name, value] of Object.entries({ name: 'Browser review', email: 'review@example.invalid', phone: '0470123456', portfolio: 'example.com' })) {
                await page.locator(`[name="${name}"]`).fill(value);
            }
            await page.locator('ui-checkbox[name="date_confirmed"]').click();
            await page.locator('ui-checkbox[name="day_parts[]"]').first().click();
            await social.click();
            await send.click();
            assert.equal(await links.count(), 1, 'Reselecting social media requires a language again.');
            await social.click();
            assert(await summary.isHidden(), 'Clearing the last conditional error hides the summary.');
            assert.equal(await links.count(), 0);
            assert.deepEqual(errors, []);
            console.log(`${width}px: conditional language error, summary count and last-error clearing passed.`);
            await context.close();
        }
    } finally {
        await browser?.close();
        fixture('cleanup');
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
