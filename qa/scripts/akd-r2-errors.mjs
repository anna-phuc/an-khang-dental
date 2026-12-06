import { chromium } from '@playwright/test';
import path from 'node:path';
const BASE = 'http://localhost:8882';
const OUT = path.resolve('..', 'sites', 'an-khang-dental', 'qa', 'qc-r2');
const b = await chromium.launch({ channel: 'chrome' });
for (const [w, h] of [[375, 812], [1280, 900]]) {
  const c = await b.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce' });
  const p = await c.newPage();
  await p.goto(BASE + '/contact/'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(3500);
  for (const [id, name] of [['akd-booking-form', 'booking'], ['akd-contact-form', 'contact']]) {
    await p.goto(BASE + '/contact/'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(3500);
    await p.locator('#' + id + ' [type=submit]').click(); await p.waitForLoadState('networkidle'); await p.waitForTimeout(600);
    const txt = await p.locator('[role=alert]').allInnerTexts();
    console.log(w, name, p.url().slice(-70), txt.join(' | ').slice(0, 250));
    await p.screenshot({ path: `${OUT}/contact-${name}-errors-${w}.png`, fullPage: w === 375 });
  }
  await c.close();
}
await b.close();
