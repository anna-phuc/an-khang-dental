// QC tương tác an-khang-dental: ảnh trạng thái + axe cho Search. Chạy từ qa/: node scripts/akd-interact.mjs
import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import path from 'node:path';
const BASE = 'http://localhost:8882';
const OUT = path.resolve('..', 'sites', 'an-khang-dental', 'qa', 'qc-r2');
const b = await chromium.launch({ channel: 'chrome' });
const m = await b.newContext({ viewport: { width: 375, height: 812 }, reducedMotion: 'reduce', hasTouch: true });
let p = await m.newPage();
await p.goto(BASE + '/'); await p.waitForLoadState('networkidle');
await p.locator('.akd-mnav > summary').click(); await p.waitForTimeout(400);
await p.screenshot({ path: `${OUT}/menu-open-375.png` });
const mn = await p.evaluate(() => { const pn = document.querySelector('.akd-mnav__panel'); const r = pn.getBoundingClientRect(); return { h: Math.round(r.height), links: [...pn.querySelectorAll('a')].map((a) => Math.round(a.getBoundingClientRect().height)) }; });
console.log('menu', JSON.stringify(mn));
await p.goto(BASE + '/'); await p.evaluate(() => window.scrollTo(0, 1500)); await p.waitForTimeout(500);
await p.screenshot({ path: `${OUT}/back-to-top-375.png` });
console.log('bttop visible', await p.locator('.akd-to-top').isVisible(), JSON.stringify(await p.locator('.akd-to-top').boundingBox()), 'bar', JSON.stringify(await p.locator('.akd-actionbar').boundingBox()));
await p.goto(BASE + '/pricing/'); await p.waitForLoadState('networkidle');
await p.screenshot({ path: `${OUT}/pricing-375-viewport.png` });
const tabs = p.locator('[role=tab]'); console.log('tabs', await tabs.count());
await tabs.nth(2).click(); await p.waitForTimeout(400);
await p.screenshot({ path: `${OUT}/pricing-tab3-375.png`, fullPage: true });
await p.goto(BASE + '/'); const q = p.locator('.akd-faq__panel').first(); 
await p.getByText('Frequently asked questions').scrollIntoViewIfNeeded(); await p.screenshot({ path: `${OUT}/faq-375.png` });
// form errors
await p.goto(BASE + '/contact/'); await p.waitForLoadState('networkidle');
await p.locator('#akd-booking-form [type=submit]').click(); await p.waitForLoadState('networkidle'); await p.waitForTimeout(500);
await p.screenshot({ path: `${OUT}/contact-booking-errors-375.png` });
console.log('errors url', p.url(), (await p.locator('[role=alert], .akd-form__error, .akd-error').allInnerTexts()).join(' | ').slice(0, 300));
// 768 menu + 1024
const t = await b.newContext({ viewport: { width: 768, height: 1024 }, reducedMotion: 'reduce' });
p = await t.newPage(); await p.goto(BASE + '/'); await p.locator('.akd-mnav > summary').click(); await p.waitForTimeout(400);
await p.screenshot({ path: `${OUT}/menu-open-768.png` });
// axe on search pages
const a = await b.newContext({ viewport: { width: 375, height: 812 }, reducedMotion: 'reduce' });
for (const u of ['/?s=cleaning', '/?s=zzzzqqq']) { const pg = await a.newPage(); await pg.goto(BASE + u); const r = await new AxeBuilder({ page: pg }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze(); console.log('axe', u, r.violations.map((v) => v.impact + ':' + v.id + ':' + v.nodes.length)); }
await b.close();
