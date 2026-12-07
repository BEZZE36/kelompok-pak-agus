/**
 * Visual spot-check for the TNLL redesign (layouts phase).
 * Captures / and /admin/login at 3 viewports and reports console errors.
 * Usage: node scripts/spot-check-layouts.mjs [baseUrl]
 */
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.argv[2] || 'http://127.0.0.1:8001';
const VIEWPORTS = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'mobile', width: 390, height: 844 },
];
const PAGES = [
    { name: 'home', path: '/' },
    { name: 'admin-login', path: '/admin/login' },
];

const OUT_DIR = 'storage/spot-check';
fs.mkdirSync(OUT_DIR, { recursive: true });

const browser = await chromium.launch();
let failures = 0;

for (const vp of VIEWPORTS) {
    const context = await browser.newContext({
        viewport: { width: vp.width, height: vp.height },
    });
    for (const page of PAGES) {
        const p = await context.newPage();
        const consoleIssues = [];
        p.on('console', (msg) => {
            if (msg.type() === 'error' || msg.type() === 'warning') {
                let url = '';
                try { url = msg.location()?.url || ''; } catch {}
                consoleIssues.push(`[${msg.type()}] ${msg.text().slice(0, 160)} ${url ? ':: ' + url.slice(0, 140) : ''}`);
            }
        });
        p.on('pageerror', (err) => consoleIssues.push(`[pageerror] ${err.message.slice(0, 200)}`));
        p.on('requestfailed', (req) => consoleIssues.push(`[reqfail] ${req.url().slice(0, 160)} :: ${req.failure()?.errorText}`));

        try {
            await p.goto(BASE + page.path, { waitUntil: 'networkidle', timeout: 45000 });
            await p.waitForTimeout(1200);
            const file = `${OUT_DIR}/${page.name}-${vp.name}.png`;
            await p.screenshot({ path: file, fullPage: false });
            if (consoleIssues.length) {
                failures++;
                console.log(`FAIL ${page.path} @${vp.name}:`);
                [...new Set(consoleIssues)].slice(0, 8).forEach((i) => console.log('   ' + i));
            } else {
                console.log(`OK   ${page.path} @${vp.name} -> ${file}`);
            }
        } catch (e) {
            failures++;
            console.log(`ERR  ${page.path} @${vp.name}: ${e.message.slice(0, 200)}`);
        }
        await p.close();
    }
    await context.close();
}

await browser.close();
console.log(failures ? `\n${failures} page(s) with issues` : '\nAll clean');
process.exit(0);
