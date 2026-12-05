// Renders the share images (og:image) from the local /tools/social-cards/{page} routes to public/social/{page}.png.
// Run after changing a headline, the edition date or the card design:
//   BASE_URL=https://<site>.test NODE_PATH="$(npm root -g)" node scripts/build-social-images.cjs
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.BASE_URL || 'https://sulu-sea.test';
const pages = ['home', 'makers', 'organisations', 'volunteers'];
const out = path.join(__dirname, '..', 'public', 'social');
fs.mkdirSync(out, { recursive: true });

(async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
        const page = await context.newPage();
        for (const name of pages) {
            const response = await page.goto(`${baseUrl}/tools/social-cards/${name}`);
            if (!response || response.status() !== 200) throw new Error(`${name}: HTTP ${response && response.status()}`);
            await page.waitForLoadState('networkidle');
            await page.evaluate(async () => {
                await document.fonts.ready;
                await Promise.all([...document.images].map(image => image.decode()));
            });
            const card = page.locator('[data-social-card]');
            const box = await card.boundingBox();
            if (Math.round(box.width) !== 1200 || Math.round(box.height) !== 630) throw new Error(`${name}: card is ${box.width}x${box.height}`);
            const overflow = await card.evaluate(el => el.scrollHeight > el.clientHeight || el.scrollWidth > el.clientWidth);
            if (overflow) throw new Error(`${name}: content overflows the card`);
            await card.screenshot({ path: path.join(out, `${name}.png`) });
            console.log(`public/social/${name}.png`);
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
