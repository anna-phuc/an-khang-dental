// QC-BACKEND vòng 2 – AKD: Settings (hợp lệ / sai / khôi phục), meta box dịch vụ, Elementor editor Home (KHÔNG lưu/Update).
import { launch, watch, login } from './be-r2-lib.mjs';
const BASE = 'http://localhost:8882';
const out = {};
const browser = await launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
out.login = await login(page, BASE);
const S = (f) => `[name="akd_site_settings[${f}]"]`;
const front = async (u) => (await (await ctx.request.get(BASE + u)).text());
const SETTINGS = BASE + '/wp-admin/options-general.php?page=akd-settings';
const save = async () => { await Promise.all([page.waitForURL(/settings-updated/), page.click('#submit')]); };
const msgs = async () => (await page.locator('.wrap .settings-error, .wrap .notice').allInnerTexts()).map((m) => m.replace(/\s+/g, ' ').trim().slice(0, 150)).filter((m) => !/PHP 8\.2/.test(m));

await page.goto(SETTINGS);
out.h1 = (await page.locator('.wrap h1').first().innerText()).trim();
out.inputCount = await page.locator('[name^="akd_site_settings["]').count();
const origPhone = await page.inputValue(S('phone'));
const origSat = await page.inputValue('[name="akd_site_settings[hours][saturday][closes]"]');
const origAbout = await page.inputValue(S('footer_about'));

// 1) hợp lệ
await page.fill(S('phone'), '(408) 555-0188');
await page.fill('[name="akd_site_settings[hours][saturday][closes]"]', '15:00');
await page.fill(S('footer_about'), 'QC2 admin saved footer intro');
await save();
out.validMsgs = await msgs();
const home = await front('/');
out.validFront = { newPhone: (home.match(/555-0188/g) || []).length, oldPhone: (home.match(/555-0142/g) || []).length, intro: home.includes('QC2 admin saved footer intro'), sat3pm: home.includes('3:00 PM') };
const contact = await front('/contact/');
out.validContact = { newPhone: (contact.match(/555-0188/g) || []).length, oldPhone: (contact.match(/555-0142/g) || []).length };

// 2) sai: điện thoại không hợp lệ + giờ đóng < giờ mở
await page.goto(SETTINGS);
await page.fill(S('phone'), 'abc');
await page.fill('[name="akd_site_settings[hours][monday][closes]"]', '07:00');
await save();
out.invalidMsgs = await msgs();
await page.goto(SETTINGS);
out.invalidKept = { phone: await page.inputValue(S('phone')), monCloses: await page.inputValue('[name="akd_site_settings[hours][monday][closes]"]') };
const home2 = await front('/');
out.invalidFront = { phone0188: (home2.match(/555-0188/g) || []).length, abc: home2.includes('>abc<') };

// 3) khôi phục
await page.fill(S('phone'), origPhone);
await page.fill('[name="akd_site_settings[hours][saturday][closes]"]', origSat);
await page.fill(S('footer_about'), origAbout);
await save();
const home3 = await front('/');
out.restored = { oldPhone: (home3.match(/555-0142/g) || []).length, newPhone: (home3.match(/555-0188/g) || []).length, qc2: home3.includes('QC2') };
out.settingsConsole = [...sink.console];

// 4) meta box dịch vụ 38
sink.console.length = 0; sink.failed.length = 0;
await page.goto(`${BASE}/wp-admin/post.php?post=38&action=edit`);
await page.waitForFunction(() => window.wp?.data?.select('core/editor'), null, { timeout: 60000 });
await page.waitForTimeout(2000);
out.serviceMetaBox = { priceField: await page.locator('#akd-price-from').count(), priceValue: await page.locator('#akd-price-from').inputValue().catch(() => null), items: await page.locator('#akd-price-items').count(), detailPage: await page.locator('[name="akd_detail_page"]').count() };
out.serviceEditorConsole = [...sink.console];

// 5) Elementor editor – Home (31)
sink.console.length = 0; sink.failed.length = 0;
await page.goto(`${BASE}/wp-admin/post.php?post=31&action=elementor`);
await page.waitForFunction(() => window.elementor && window.elementor.documents && document.querySelector('#elementor-preview-iframe'), null, { timeout: 90000 });
const fr = page.frameLocator('#elementor-preview-iframe');
await fr.locator('.elementor-widget').first().waitFor({ timeout: 90000 });
await page.waitForTimeout(4000); // bắt buộc: preview dựng widget bất đồng bộ
const frame = page.frames().find((f) => f.url().includes('elementor-preview'));
const text = frame ? await frame.evaluate(() => document.body.innerText) : '';
const html = frame ? await frame.evaluate(() => document.body.innerHTML) : '';
out.elementor = {
  widgets: frame ? await frame.locator('.elementor-widget').count() : 0,
  rawShortcodes: (html.match(/\[akd_[a-z_]+/g) || []).length,
  hasPhone: /\(408\) 555-0142/.test(text),
  priceTextSample: (text.match(/From \$[\d,]+/g) || []).slice(0, 3),
  phoneCount: (text.match(/555-0142/g) || []).length,
  consoleErrors: sink.console.filter((e) => !/gravatar|ERR_BLOCKED|Failed to load resource/.test(e)),
  consoleErrorsAll: [...sink.console],
  failed: sink.failed.filter((x) => !/ERR_ABORTED/.test(x)),
};
console.log(JSON.stringify(out, null, 1));
await browser.close();
