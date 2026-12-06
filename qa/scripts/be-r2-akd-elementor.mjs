// QC-BACKEND vòng 2 – AKD: Elementor editor Home, shortcode trong preview có được thay bằng giá trị thật không (không lưu).
import { launch, watch, login } from './be-r2-lib.mjs';
const BASE = process.env.BASE || 'http://localhost:8882';
const POST = process.env.POST || '31';
const out = {};
const browser = await launch();
const page = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
await login(page, BASE);
await page.goto(`${BASE}/wp-admin/post.php?post=${POST}&action=elementor`);
await page.waitForFunction(() => window.elementor && document.querySelector('#elementor-preview-iframe'), null, { timeout: 90000 });
await page.frameLocator('#elementor-preview-iframe').locator('.elementor-widget').first().waitFor({ timeout: 90000 });
await page.waitForTimeout(4000); // bắt buộc: preview dựng widget bất đồng bộ
const frame = page.frames().find((f) => f.url().includes('elementor-preview'));
const info = await frame.evaluate(() => {
  const text = document.body.innerText;
  const html = document.body.innerHTML;
  const ctx = [];
  const re = /\[(akd|lk)_[a-z_]+[^\]]*\]/g;
  let m;
  while ((m = re.exec(html)) && ctx.length < 20) ctx.push(html.slice(Math.max(0, m.index - 110), m.index + m[0].length + 10).replace(/\s+/g, ' '));
  return {
    rawInVisibleText: (text.match(/\[(akd|lk)_[a-z_]+/g) || []).length,
    rawInHtml: (html.match(/\[(akd|lk)_[a-z_]+/g) || []).length,
    ctx,
    widgets: document.querySelectorAll('.elementor-widget').length,
    phones: (text.match(/\(\d{3}\) 555-0\d{3}/g) || []).slice(0, 5),
    prices: (text.match(/\$[\d,]{2,6}/g) || []).slice(0, 8),
    hours: (text.match(/\d{1,2}:\d{2} [AP]M/g) || []).slice(0, 4),
  };
});
out.info = info;
out.editorConsole = [...sink.console];
out.failed = sink.failed.filter((x) => !/ERR_ABORTED/.test(x));
console.log(JSON.stringify(out, null, 1));
await browser.close();
