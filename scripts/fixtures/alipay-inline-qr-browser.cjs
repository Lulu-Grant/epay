const {chromium} = require(process.env.EPAY_PLAYWRIGHT_MODULE || 'playwright');
const {PNG} = require('pngjs');
const jsQR = require('jsqr');

module.exports = async function ({origin, fields, row, state, html, check}) {
    const browser = await chromium.launch({headless: true, executablePath: process.env.EPAY_TEST_CHROME});
    try {
        for (const [name, entry, width] of [['desktop', 'submit', 1200], ['mobile', 'mapi', 390], ['long', 'mapi', 390]]) {
            const data = fields(name);
            const submitted = await fetch(origin + '/' + entry + '.php', {method: 'POST', headers: html,
                body: new URLSearchParams(data), redirect: 'manual'});
            const body = await submitted.text();
            const order = await row(name);
            check(submitted.status < 400 && order && Number(order.status) === 0, entry + ' created unpaid order');
            const fallback = name === 'long';
            const expected = 'https://qr.alipay.com/' + order.trade_no + '?a=1&b=%2F' + (fallback ? 'a'.repeat(96) : '');
            if (entry === 'mapi') check(JSON.parse(body).qrcode === expected, 'MAPI contains original upstream URL');
            const page = await browser.newPage({viewport: {width, height: 850}, userAgent: width === 390
                ? 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36'
                : html['User-Agent']});
            let qrScript = 0;
            await page.route('**/*', route => {
                const req = route.request();
                if (req.url().includes('jquery.qrcode')) qrScript++;
                if (!req.url().startsWith(origin + '/') || (!fallback && req.resourceType() === 'script')) return route.abort();
                return route.continue();
            });
            const before = (await state()).calls;
            const response = await page.goto(origin + '/pay/qrcode/' + order.trade_no + '/', {waitUntil:'domcontentloaded'});
            check(response.status() === 200 && /private/.test(response.headers()['cache-control'])
                && /no-store/.test(response.headers()['cache-control']), 'Per-order HTML is private and no-store');
            const source = await response.text();
            check(source.includes('<svg ') === !fallback, 'Correct QR representation in first HTTP response');
            const qr = page.locator(fallback ? '#qrcode canvas' : '#qrcode svg');
            await qr.waitFor({timeout: 5000});
            check(await qr.count() === 1 && qrScript === Number(fallback), 'Single QR and correct script requests');
            const png = PNG.sync.read(await qr.screenshot());
            const decoded = jsQR(new Uint8ClampedArray(png.data), png.width, png.height);
            check(decoded && decoded.data === expected, 'Screenshot decodes to exact order-specific URL: ' + name);
            check((await state()).calls === before + 1, 'Rendering invoked the fixture upstream exactly once');
            await page.close();
        }
    } finally {
        await browser.close();
    }
};
