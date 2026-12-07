import lighthouse from 'lighthouse';
import * as chromeLauncher from 'chrome-launcher';
import fs from 'fs';
import path from 'path';

const BASE = 'http://127.0.0.1:8001';

// List all public routes to test — extracted from router/index.js
const routes = [
  { path: '/', name: 'Home' },
  { path: '/about', name: 'About' },
  { path: '/contact', name: 'Contact' },
  { path: '/faq', name: 'FAQ' },
  { path: '/privacy', name: 'Privacy' },
  { path: '/terms', name: 'Terms' },
  { path: '/testimonials', name: 'Testimonials Index' },
  { path: '/testimonials/create', name: 'Testimonials Create' },
  { path: '/destinations', name: 'Destinations Index' },
  { path: '/flora', name: 'Flora Index' },
  { path: '/fauna', name: 'Fauna Index' },
  { path: '/gallery', name: 'Gallery Index' },
  { path: '/news', name: 'News Index' },
  { path: '/blog', name: 'Blog Index' },
  { path: '/events', name: 'Events Index' },
  { path: '/explore/map', name: 'Explore Map' },
  { path: '/login', name: 'Login' },
  { path: '/register', name: 'Register' },
  { path: '/forgot-password', name: 'Forgot Password' },
  // detail pages — will be resolved dynamically
];

async function fetchSlugs() {
  const tryFetch = async (url) => {
    try {
      const r = await fetch(url);
      if (!r.ok) return [];
      const j = await r.json();
      return j;
    } catch { return []; }
  };
  // Try to get one slug per type from API
  const dest = await tryFetch(`${BASE}/api/destinations`);
  const flora = await tryFetch(`${BASE}/api/flora`);
  const fauna = await tryFetch(`${BASE}/api/fauna`);
  const gallery = await tryFetch(`${BASE}/api/gallery`);
  const news = await tryFetch(`${BASE}/api/news`);
  const blog = await tryFetch(`${BASE}/api/blog`);
  const events = await tryFetch(`${BASE}/api/events`);

  const pickSlug = (data) => {
    if (!data) return null;
    if (Array.isArray(data)) return data[0]?.slug;
    if (data.data && Array.isArray(data.data)) return data.data[0]?.slug;
    if (data.destinations && Array.isArray(data.destinations)) return data.destinations[0]?.slug;
    if (data.flora && Array.isArray(data.flora)) return data.flora[0]?.slug;
    if (data.galleries && Array.isArray(data.galleries)) return data.galleries[0]?.slug;
    return data.slug || null;
  };

  const maybeAdd = (arr, type, data, basePath) => {
    let slug = null;
    if (type === 'destinations' && data?.destinations) slug = data.destinations[0]?.slug;
    else if (type === 'flora' && data?.data) slug = data.data[0]?.slug || data[0]?.slug;
    else slug = pickSlug(data);
    // Try alternative structure
    if (!slug && data && typeof data === 'object') {
      // for our API: /api/destinations returns {data: [...]} or [{slug}]
      const first = Array.isArray(data) ? data[0] : data.data?.[0] || data.destinations?.[0];
      slug = first?.slug;
    }
    if (slug) arr.push({ path: `/${basePath}/${slug}`, name: `${basePath} Detail (${slug})` });
  };

  // Use direct fetch with more precise handling
  try {
    const d = await fetch(`${BASE}/api/destinations`).then(r=>r.json()).catch(()=>null);
    if (d?.data?.[0]?.slug) routes.push({ path: `/destinations/${d.data[0].slug}`, name: 'Destinations Detail' });
    else if (Array.isArray(d) && d[0]?.slug) routes.push({ path: `/destinations/${d[0].slug}`, name: 'Destinations Detail' });
  } catch {}
  try {
    const f = await fetch(`${BASE}/api/flora`).then(r=>r.json()).catch(()=>null);
    const slug = f?.data?.[0]?.slug || f?.[0]?.slug;
    if (slug) routes.push({ path: `/flora/${slug}`, name: 'Flora Detail' });
  } catch {}
  try {
    const f = await fetch(`${BASE}/api/fauna`).then(r=>r.json()).catch(()=>null);
    const slug = f?.data?.[0]?.slug || f?.[0]?.slug;
    if (slug) routes.push({ path: `/fauna/${slug}`, name: 'Fauna Detail' });
  } catch {}
  try {
    const g = await fetch(`${BASE}/api/gallery`).then(r=>r.json()).catch(()=>null);
    const slug = g?.data?.[0]?.slug || g?.[0]?.slug;
    if (slug) routes.push({ path: `/gallery/${slug}`, name: 'Gallery Detail' });
  } catch {}
  try {
    const n = await fetch(`${BASE}/api/news`).then(r=>r.json()).catch(()=>null);
    const slug = n?.data?.[0]?.slug || n?.[0]?.slug;
    if (slug) routes.push({ path: `/news/${slug}`, name: 'News Detail' });
  } catch {}
  try {
    const b = await fetch(`${BASE}/api/blog`).then(r=>r.json()).catch(()=>null);
    const slug = b?.data?.[0]?.slug || b?.[0]?.slug;
    if (slug) routes.push({ path: `/blog/${slug}`, name: 'Blog Detail' });
  } catch {}
  try {
    const e = await fetch(`${BASE}/api/events`).then(r=>r.json()).catch(()=>null);
    const slug = e?.data?.[0]?.slug || e?.[0]?.slug || e?.[0]?.slug;
    if (slug) routes.push({ path: `/events/${slug}`, name: 'Events Detail' });
  } catch {}
}

await fetchSlugs();
console.log('Routes to test:', routes.map(r=>r.path).join(', '));

const chrome = await chromeLauncher.launch({
  chromeFlags: ['--headless', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'],
});

const results = [];

for (const route of routes) {
  const url = `${BASE}${route.path}`;
  console.log(`\n=== Testing ${route.name} — ${url} ===`);
  try {
    const runnerResult = await lighthouse(url, {
      port: chrome.port,
      onlyCategories: ['performance', 'accessibility', 'best-practices', 'seo'],
      throttlingMethod: 'simulate',
      formFactor: 'mobile',
      throttling: {
        rttMs: 40,
        throughputKbps: 10240,
        cpuSlowdownMultiplier: 1,
        requestLatencyMs: 0,
        downloadThroughputKbps: 0,
        uploadThroughputKbps: 0,
      },
      screenEmulation: { mobile: true, width: 412, height: 823, deviceScaleFactor: 1.75, disabled: false },
      emulatedUserAgent: 'Mozilla/5.0 (Linux; Android 11; moto g power) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Mobile Safari/537.36',
    }, {
      extends: 'lighthouse:default',
    });

    const lhr = runnerResult.lhr;
    const perf = Math.round(lhr.categories.performance.score * 100);
    const acc = Math.round(lhr.categories.accessibility.score * 100);
    const bp = Math.round(lhr.categories['best-practices'].score * 100);
    const seo = Math.round(lhr.categories.seo.score * 100);
    const lcp = lhr.audits['largest-contentful-paint']?.displayValue || 'n/a';
    const cls = lhr.audits['cumulative-layout-shift']?.displayValue || 'n/a';
    const inp = lhr.audits['interaction-to-next-paint']?.displayValue || lhr.audits['experimental-interaction-to-next-paint']?.displayValue || 'n/a';
    const tbt = lhr.audits['total-blocking-time']?.displayValue || 'n/a';
    const fcp = lhr.audits['first-contentful-paint']?.displayValue || 'n/a';

    console.log(`  Performance: ${perf} | Accessibility: ${acc} | Best Practices: ${bp} | SEO: ${seo}`);
    console.log(`  LCP: ${lcp} | CLS: ${cls} | INP: ${inp} | TBT: ${tbt} | FCP: ${fcp}`);

    results.push({ route: route.path, name: route.name, perf, acc, bp, seo, lcp, cls, inp, tbt, fcp, url });

    // Save individual html report
    const reportDir = './lighthouse-reports';
    if (!fs.existsSync(reportDir)) fs.mkdirSync(reportDir, { recursive: true });
    const safeName = route.path.replace(/\//g, '_') || '_home';
    fs.writeFileSync(path.join(reportDir, `${safeName}.json`), JSON.stringify(lhr, null, 2));
    fs.writeFileSync(path.join(reportDir, `${safeName}.html`), runnerResult.report);

  } catch (e) {
    console.error(`  ERROR testing ${url}:`, e.message);
    results.push({ route: route.path, name: route.name, error: e.message, url });
  }
}

await chrome.kill();

// Summary table
console.log('\n\n========== SUMMARY ==========');
console.log('Route | Perf | Acc | BP | SEO | LCP | CLS | INP');
console.log('------|------|-----|----|-----|-----|-----|----');
for (const r of results) {
  if (r.error) {
    console.log(`${r.route} | ERROR: ${r.error}`);
  } else {
    const pass = (r.perf >= 91 && r.acc >= 91 && r.bp >= 91 && r.seo >= 91) ? '✓ PASS 91+' : '✗ FAIL';
    console.log(`${r.route} | ${r.perf} | ${r.acc} | ${r.bp} | ${r.seo} | ${r.lcp} | ${r.cls} | ${r.inp} | ${pass}`);
  }
}

const allPass = results.filter(r=>!r.error).every(r=> r.perf>=90 && r.acc>=90 && r.bp>=90 && r.seo>=90);
console.log(`\nOverall: ${allPass ? 'ALL PAGES PASS 90+' : 'SOME PAGES NEED IMPROVEMENT'}`);

fs.writeFileSync('./lighthouse-summary.json', JSON.stringify(results, null, 2));
console.log('Summary saved to lighthouse-summary.json');
