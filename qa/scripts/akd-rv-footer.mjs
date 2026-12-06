// An Khang Dental – Review RV-1/RV-2: footer newsletter field width, columns, Back to top vs footer links at the end of the page.
// Run from qa/: node scripts/akd-rv-footer.mjs <outDir|-> [/,/contact/] [360,…,1920]   (REDUCE=1 → reduced motion)
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const BASE = 'http://localhost:8882';
const OUT = process.argv[2] && process.argv[2] !== '-' ? process.argv[2] : null;
const PAGES = (process.argv[3] || '/,/contact/').split(',');
const WIDTHS = (process.argv[4] || '360,375,768,1024,1100,1199,1200,1280,1340,1366,1440,1920').split(',').map(Number);
const REDUCE = process.env.REDUCE === '1';
if (OUT) fs.mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch({ channel: 'chrome' });
let bad = 0;
for (const p of PAGES) {
  for (const w of WIDTHS) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 800 }, reducedMotion: REDUCE ? 'reduce' : 'no-preference' });
    const page = await ctx.newPage();
    await page.goto(BASE + p, { waitUntil: 'load' });
    await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
    await page.waitForTimeout(700);
    const m = await page.evaluate(() => {
      const r = (el) => { const b = el.getBoundingClientRect(); return { x: Math.round(b.left), y: Math.round(b.top), w: Math.round(b.width), h: Math.round(b.height), r: Math.round(b.right), b: Math.round(b.bottom) }; };
      const input = document.querySelector('.akd-footer .akd-one-row .akd-input');
      const btn = document.querySelector('.akd-footer .akd-one-row .akd-btn');
      const top = document.querySelector('.akd-to-top');
      const cs = getComputedStyle(top);
      const covered = [];
      document.querySelectorAll('.akd-footer a, .akd-footer button, .akd-footer input').forEach((a) => {
        const b = a.getBoundingClientRect();
        if (!b.width || b.bottom < 0 || b.top > innerHeight) return;
        const pts = [[b.left + b.width / 2, b.top + b.height / 2], [b.left + 2, b.top + b.height / 2], [b.right - 2, b.top + b.height / 2]];
        pts.forEach(([x, y]) => {
          if (y < 0 || y > innerHeight - 1 || x < 0 || x > innerWidth - 1) return;
          const hit = document.elementFromPoint(x, y);
          // Links scrolled under the sticky header are not the point here; anything else on top is.
          if (hit && !a.contains(hit) && !hit.contains(a) && !hit.closest('.akd-header')) covered.push((a.textContent || a.name || '').trim().slice(0, 20) + ' @' + Math.round(x) + ',' + Math.round(y) + ' by ' + hit.className);
        });
      });
      const cols = [...document.querySelectorAll('.akd-footer__grid > *')].map(r);
      let overlap = 0;
      for (let i = 0; i < cols.length; i++) for (let j = i + 1; j < cols.length; j++) {
        const a = cols[i], c = cols[j];
        if (a.x < c.r && c.x < a.r && a.y < c.b && c.y < a.b) overlap++;
      }
      const hours = document.querySelector('.akd-footer .akd-hours');
      const visit = hours ? hours.parentElement : null;
      return {
        scrollW: document.documentElement.scrollWidth, vw: innerWidth,
        input: r(input), btn: r(btn), top: { ...r(top), radius: cs.borderRadius, bg: cs.backgroundColor, visible: top.classList.contains('is-visible') },
        covered, overlap, cols: cols.map((c) => c.x + '-' + c.r + '/' + c.y),
        hoursFit: hours && visit ? Math.round(hours.getBoundingClientRect().right) <= Math.round(visit.getBoundingClientRect().right) + 0.5 : null,
      };
    });
    const topOk = m.top.visible && m.top.w === m.top.h && m.top.w >= 44 && m.top.radius === '50%' && (w < 768 || m.top.w === 52);
    const ok = topOk && m.input.w >= 200 &&m.input.y === m.btn.y && m.input.h === 52 && m.btn.h === 52 && !m.covered.length && !m.overlap && m.scrollW <= m.vw && m.hoursFit !== false;
    if (!ok) bad++;
    console.log((ok ? 'OK ' : 'BAD') + ' ' + p + ' ' + w + ' input ' + m.input.w + 'x' + m.input.h + '@' + m.input.y + ' btn ' + m.btn.w + 'x' + m.btn.h + '@' + m.btn.y + ' top ' + m.top.w + 'x' + m.top.h + ' r=' + m.top.radius + ' vis=' + m.top.visible + ' scrollW=' + m.scrollW + ' overlap=' + m.overlap + ' hoursFit=' + m.hoursFit + ' covered=' + JSON.stringify(m.covered) + ' cols=' + m.cols.join(' '));
    if (OUT) {
      const name = (p === '/' ? 'home' : p.replace(/\//g, '')) + '-' + w + '-bottom.png';
      await page.screenshot({ path: path.join(OUT, name) });
    }
    await ctx.close();
  }
}
await browser.close();
console.log('bad=' + bad);
