import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const BASE = 'http://127.0.0.1:8001';
const routes = [
  '/', '/about','/contact','/faq','/privacy','/terms',
  '/testimonials','/testimonials/create',
  '/destinations','/flora','/fauna','/gallery','/news','/blog','/events','/explore/map',
  '/login','/register','/forgot-password'
];

// Try to fetch real slugs
async function getSlugs() {
  const fetchJson = async (url) => {
    try { const r = await fetch(url); if(!r.ok) return null; return await r.json(); } catch { return null; }
  };
  const d = await fetchJson(`${BASE}/api/destinations`);
  const slugD = d?.data?.[0]?.slug || (Array.isArray(d)&&d[0]?.slug);
  if(slugD) routes.push(`/destinations/${slugD}`);
  const f = await fetchJson(`${BASE}/api/flora`);
  const slugF = f?.data?.[0]?.slug || (Array.isArray(f)&&f[0]?.slug);
  if(slugF) routes.push(`/flora/${slugF}`);
  const fa = await fetchJson(`${BASE}/api/fauna`);
  const slugFa = fa?.data?.[0]?.slug || (Array.isArray(fa)&&fa[0]?.slug);
  if(slugFa) routes.push(`/fauna/${slugFa}`);
  const g = await fetchJson(`${BASE}/api/gallery`);
  const slugG = g?.data?.[0]?.slug || (Array.isArray(g)&&g[0]?.slug);
  if(slugG) routes.push(`/gallery/${slugG}`);
  const n = await fetchJson(`${BASE}/api/news`);
  const slugN = n?.data?.[0]?.slug || (Array.isArray(n)&&n[0]?.slug);
  if(slugN) routes.push(`/news/${slugN}`);
  const b = await fetchJson(`${BASE}/api/blog`);
  const slugB = b?.data?.[0]?.slug || (Array.isArray(b)&&b[0]?.slug);
  if(slugB) routes.push(`/blog/${slugB}`);
  const e = await fetchJson(`${BASE}/api/events`);
  const slugE = e?.data?.[0]?.slug || (Array.isArray(e)&&e[0]?.slug);
  if(slugE) routes.push(`/events/${slugE}`);
}

await getSlugs();
console.log('Routes to test:', routes);

const outDir = './lighthouse-reports';
if (!fs.existsSync(outDir)) fs.mkdirSync(outDir, { recursive: true });

const results = [];

for (const route of routes) {
  const url = `${BASE}${route}`;
  const safe = route === '/' ? '_home' : route.replace(/\//g,'_').replace(/^_/,'');
  const jsonPath = path.join(outDir, safe + '.report.json');
  console.log(`\n=== ${route} -> ${safe} ===`);
  try {
    const cmd = `npx --yes lighthouse "${url}" --preset=desktop --output=json --output=html --output-path="${outDir}/${safe}" --chrome-flags="--headless --no-sandbox --disable-gpu --disable-dev-shm-usage" --only-categories=performance,accessibility,best-practices,seo --quiet --max-wait-for-load=30000`;
    execSync(cmd, { stdio: 'inherit', timeout: 90000 });
    const data = JSON.parse(fs.readFileSync(jsonPath, 'utf8'));
    const perf = Math.round(data.categories.performance.score*100);
    const acc = Math.round(data.categories.accessibility.score*100);
    const bp = Math.round(data.categories['best-practices'].score*100);
    const seo = Math.round(data.categories.seo.score*100);
    const lcp = data.audits['largest-contentful-paint']?.displayValue || '';
    const cls = data.audits['cumulative-layout-shift']?.displayValue || '';
    const tbt = data.audits['total-blocking-time']?.displayValue || '';
    console.log(`  -> Perf ${perf} Acc ${acc} BP ${bp} SEO ${seo} LCP ${lcp} CLS ${cls} TBT ${tbt}`);
    results.push({ route, perf, acc, bp, seo, lcp, cls, tbt });
  } catch (e) {
    console.error('  ERROR', e.message);
    results.push({ route, error: e.message });
  }
}

console.log('\n\n===== SUMMARY =====');
console.log('Route | Perf | Acc | BP | SEO | LCP | CLS | TBT | Status');
for (const r of results) {
  if (r.error) console.log(`${r.route} | ERROR ${r.error}`);
  else {
    const ok = (r.perf>=91 && r.acc>=91 && r.bp>=90 && r.seo>=90) ? 'PASS' : 'FAIL';
    console.log(`${r.route} | ${r.perf} | ${r.acc} | ${r.bp} | ${r.seo} | ${r.lcp} | ${r.cls} | ${r.tbt} | ${ok}`);
  }
}
fs.writeFileSync('./lighthouse-summary.json', JSON.stringify(results, null, 2));
console.log('Saved lighthouse-summary.json');
