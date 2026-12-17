const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');

const base = process.env.ARZBIN_URL || 'http://127.0.0.1:8000';
const now = Math.floor(Date.now() / 1000);
const day = 86400000;
const end = Date.parse('2026-12-17T00:00:00Z');
const iso = (date) => new Date(date).toISOString().slice(0, 10);
const wait = (page, fn) => page.waitForFunction(fn, undefined, { timeout: 8000 });

async function main() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined });
    try {
        const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
        page.setDefaultTimeout(8000);
        const errors = [];
        page.on('pageerror', (error) => errors.push(error.message));
        let failHistory = false;
        await page.route('**/rates.php?*', async (route) => {
            const market = new URL(route.request().url()).searchParams.get('market');
            const free = market === 'free';
            const prices = free ? { USD: 100000, EUR: 125000 } : { USD: 1, EUR: 1.25 };
            const rates = Object.fromEntries(Object.entries(prices).map(([code, price]) => [code, { price, timestamp: now }]));
            await route.fulfill({ json: { market, base: free ? 'IRT' : 'USD', rates, updatedAt: now } });
        });
        await page.route('**/history.php?*', async (route) => {
            const params = new URL(route.request().url()).searchParams;
            const market = params.get('market');
            const code = params.get('code');
            if (failHistory) return route.fulfill({ status: 503, json: { error: 'history_source_unavailable' } });
            const points = Array.from({ length: 90 }, (_, index) => ({ date: iso(end - (89 - index) * day), price: market === 'free' ? 100000 + index : 1.25 + index / 1000 }));
            await route.fulfill({ json: { market, code, base: market === 'free' ? 'IRT' : 'USD', points, asOf: iso(end) } });
        });

        await page.goto(base);
        assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
        assert.equal(await page.locator('#convert-form').count(), 0);
        await wait(page, () => document.querySelector('[data-feature="USD"] [data-price]').textContent !== '—');
        await page.locator('#currency-search').fill('EUR');
        assert.equal(await page.locator('#market-rows tr[data-currency]:visible').count(), 1);
        await page.locator('#market-rows [data-currency="EUR"] .row-currency').click();
        await wait(page, () => document.querySelector('#history-rows').rows.length === 30);
        assert.equal(await page.locator('.chart-line').count(), 1);
        await page.locator('[data-days="7"]').click();
        assert.equal(await page.locator('#history-rows tr').count(), 7);
        await page.locator('[data-days="90"]').click();
        assert.equal(await page.locator('#history-rows tr').count(), 90);
        const initial = await page.locator('#chart-readout').textContent();
        await page.locator('#chart-cursor').press('Home');
        assert.notEqual(await page.locator('#chart-readout').textContent(), initial);
        await page.locator('#chart-visual').hover({ position: { x: 230, y: 50 } });
        assert.notEqual(await page.locator('#chart-cursor').inputValue(), '0');
        await page.locator('.chart-panel summary').click();
        assert.equal(await page.locator('.history-table').isVisible(), true);

        await page.locator('[data-market="global"]').click();
        await wait(page, () => document.querySelector('#chart-unit').textContent.includes('دلار آمریکا'));
        assert.match(page.url(), /market=global/);
        assert.match(await page.locator('#history-source').getAttribute('href'), /frankfurter/);
        failHistory = true;
        await page.locator('[data-market="free"]').click();
        await page.locator('#history-retry').waitFor();
        assert.equal(await page.locator('#chart-body').isVisible(), false);
        failHistory = false;
        await page.locator('#history-retry').click();
        await page.locator('.chart-line').waitFor();
        await page.setViewportSize({ width: 360, height: 800 });
        await wait(page, () => Number(document.querySelector('#chart-visual svg')?.getAttribute('width')) === document.querySelector('#chart-visual').clientWidth);
        await page.locator('#menu').click();
        assert.equal(await page.locator('#main-nav').isVisible(), true);
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('#main-nav').isVisible(), false);

        await page.goto(`${base}/converter.php?from=EUR&market=global`);
        await wait(page, () => document.querySelector('#converted-value').value !== '—');
        await page.locator('#amount').fill('۲٫۵');
        assert.equal(await page.locator('#converted-value').textContent(), '۳٫۱۲۵');
        await page.locator('#swap').click();
        assert.equal(await page.locator('#converted-value').textContent(), '۲');
        await page.locator('#amount').fill('-1');
        assert.equal(await page.locator('#amount-error').isVisible(), true);

        await page.goto(`${base}/exchanges.php`);
        const total = await page.locator('.exchange-card').count();
        assert.ok(total > 0);
        for (const [id, name] of [['tehran', 'تهران'], ['mashhad', 'مشهد'], ['isfahan', 'اصفهان']]) {
            await page.locator('#city').selectOption(id);
            await Promise.all([page.waitForURL(`**/exchanges.php?city=${id}`), page.locator('.directory-form button').click()]);
            const tags = await page.locator('.exchange-card .area-tag').allTextContents();
            assert.ok(tags.length > 0 && tags.every((tag) => tag === name));
            assert.match(await page.locator('.exchange-card a[href^="tel:"]').first().getAttribute('href'), /^tel:\d+$/);
        }
        await page.locator('.directory-form a').click();
        assert.equal(await page.locator('.exchange-card').count(), total);
        await page.goto(`${base}/news.php`);
        await page.locator('.news-card h3 a').first().click();
        assert.match(await page.locator('.article-panel > a').getAttribute('href'), /^https:\/\/(www\.)?(irna|isna)\.ir\//);
        assert.equal((await page.goto(`${base}/article.php?id=missing`)).status(), 404);
        assert.equal((await page.goto(`${base}/currency.php?code=ZZZ`)).status(), 404);

        for (const width of [320, 600, 768, 1280]) {
            await page.setViewportSize({ width, height: 850 });
            for (const path of ['/', '/converter.php', '/currency.php?code=EUR', '/exchanges.php', '/news.php']) {
                await page.goto(`${base}${path}`);
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), `Horizontal overflow at ${width}px: ${path}`);
            }
        }
        assert.deepEqual(errors, []);
        console.log('Browser smoke tests passed (mocked upstream responses).');
    } finally {
        await browser.close();
    }
}

main().catch((error) => { console.error(error); process.exitCode = 1; });
