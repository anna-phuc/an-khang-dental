// Orchestrator check (temporary): AKD R5 – newsletter button look, pricing accordion on mobile, contact page forms.
// Usage: node qa/.orch-akd-r5.mjs <baseURL> <shotDir>
import { chromium } from 'playwright';

const [base, dir] = process.argv.slice(2);
const b = await chromium.launch({ channel: 'chrome' });
const out = {};

// 1) Footer newsletter on /our-team/ at 1280.
let ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
let p = await ctx.newPage();
await p.goto(`${base}/our-team/?orch=r5`, { waitUntil: 'networkidle' });
const nl = p.locator('#akd-newsletter-form');
await nl.scrollIntoViewIfNeeded();
await nl.screenshot({ path: `${dir}/orch-newsletter-1280.png` });
out.newsletterBtn = await nl.locator('button[type=submit]').evaluate((e) => {
  const s = getComputedStyle(e);
  return { h: e.offsetHeight, r: s.borderRadius, bg: s.backgroundColor, color: s.color, fw: s.fontWeight };
});
out.otherBtn = await p.locator('header a, header button').filter({ hasText: /Book/i }).first().evaluate((e) => {
  const s = getComputedStyle(e);
  return { h: e.offsetHeight, r: s.borderRadius, bg: s.backgroundColor, color: s.color, fw: s.fontWeight };
});
// Contact page: how many forms?
await p.goto(`${base}/contact/?orch=r5`, { waitUntil: 'networkidle' });
out.contactForms = await p.$$eval('main form', (fs) => fs.map((f) => f.id));
await p.goto(`${base}/book-appointment/?orch=r5`, { waitUntil: 'networkidle' });
out.bookForms = await p.$$eval('main form', (fs) => fs.map((f) => f.id));
await ctx.close();

// 2) Pricing accordion at 375.
ctx = await b.newContext({ viewport: { width: 375, height: 812 }, hasTouch: true, isMobile: true });
p = await ctx.newPage();
await p.goto(`${base}/pricing/?orch=r5`, { waitUntil: 'networkidle' });
const btn = p.locator('[aria-expanded]').filter({ hasText: /Preventive/i }).first();
out.pricing = { found: await btn.count() };
if (out.pricing.found) {
  await btn.scrollIntoViewIfNeeded();
  const before = await btn.getAttribute('aria-expanded');
  await btn.tap();
  await p.waitForTimeout(400);
  const after1 = await btn.getAttribute('aria-expanded');
  await btn.tap();
  await p.waitForTimeout(400);
  const after2 = await btn.getAttribute('aria-expanded');
  out.pricing = { ...out.pricing, before, after1, after2 };
  await p.screenshot({ path: `${dir}/orch-pricing-375.png` });
}
await ctx.close();
console.log(JSON.stringify(out));
await b.close();
