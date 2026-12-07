import { test, expect, Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { wp } from '../helpers/wp';

// An Khang Dental – automated checks (PLAN T18), grouped by task. Run from qa/:
//   SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts                       # whole suite
//   SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts --grep-invert @form   # no form submissions
// playwright.akd.config.ts runs 4 viewports in Chrome (+ firefox-1280 / webkit-1280 when those Playwright browsers are
// installed) and the Global Colors test (@kit-color) last, in its own project, after every other test has finished.
//
// Tags:
//   @form      submits a form. Form tests run in desktop-1280 only. A full run makes 5 accepted submissions
//              (2 booking, 2 contact – one with JavaScript off –, 1 newsletter → 5 private akd_inquiry records + 5 emails
//              in runtime/mail/) and one repeated newsletter sign-up (not stored). The site accepts 5 submissions per IP per 10 minutes:
//              do not run the @form tests twice within 10 minutes (the second run would be rate limited – the limit
//              working, not a bug).
//   @login     needs WP_ADMIN_USER / WP_ADMIN_PASSWORD in the environment (QC exports them from
//              sites/an-khang-dental/.env without printing them); skipped otherwise.
//   @kit-color changes the Primary Global Color for a moment and sets it back (S2-AC1); runs only in the "kit-color"
//              project (teardown, after every other project), so it never overlaps with tests that read colours.
//   @setup     a quick check that runs first (project "akd-setup").

const ROOT = path.join(__dirname, '..', '..');
const SITE_ROOT = path.join(ROOT, 'sites', 'an-khang-dental');
const MAIL_DIR = path.join(ROOT, 'runtime', 'mail', 'an-khang-dental');
const DEBUG_LOG = path.join(ROOT, 'runtime', 'an-khang-dental', 'wp-content', 'debug.log');
const KIT_ID = Number(wp('option get elementor_active_kit'));

/** Every public URL of the site (PLAN section 2) + the 3 posts. */
const MAIN_URLS = [
  '/', '/services/', '/services/braces-aligners/', '/services/dental-implants/', '/services/teeth-whitening/',
  '/pricing/', '/our-team/', '/about/', '/news/', '/contact/', '/book-appointment/', '/about-this-project/', '/privacy-policy/',
  '/how-often-should-you-get-a-dental-cleaning/', '/braces-or-clear-aligners-how-to-choose/', '/what-to-expect-on-implant-day/',
];
const NOT_FOUND = '/khong-ton-tai/';

const desktopOnly = (name: string) => test.skip(name !== 'desktop-1280', 'runs in desktop-1280 only');
const inquiryCount = (type?: string) =>
  Number(wp(`post list --post_type=akd_inquiry --post_status=private${type ? ` --meta_key=akd_inquiry_type --meta_value=${type}` : ''} --format=count`));
// Tests run in parallel workers, so a 'no record' check must not count records made by another test:
// each form test uses its own surname (or email) and counts only its own records.
const inquiryCountFor = (surname: string) =>
  Number(wp(`post list --post_type=akd_inquiry --post_status=private --s=${surname} --format=count`));
const inquiryCountByEmail = (email: string) =>
  Number(wp(`post list --post_type=akd_inquiry --post_status=private --meta_key=akd_email --meta_value=${email} --format=count`));
const mailFiles = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')) : []);
const logSize = () => (fs.existsSync(DEBUG_LOG) ? fs.statSync(DEBUG_LOG).size : 0);

/** Decode RFC 2047 encoded words (=?UTF-8?B|Q?…?=). */
function decodeWords(s: string): string {
  return s.replace(/=\?[A-Za-z0-9_-]+\?([BQ])\?([^?]*)\?=\s*/gi, (_, enc, txt) =>
    enc.toUpperCase() === 'B'
      ? Buffer.from(txt, 'base64').toString('utf8')
      : Buffer.from(txt.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (_m: string, h: string) => String.fromCharCode(parseInt(h, 16))), 'latin1').toString('utf8'),
  );
}

/** Subject + decoded body of an .eml file (plain 8bit, quoted-printable or base64 bodies). */
function readMail(file: string): { subject: string; body: string } {
  const raw = fs.readFileSync(path.join(MAIL_DIR, file), 'utf8');
  const split = raw.search(/\r?\n\r?\n/);
  const head = split >= 0 ? raw.slice(0, split) : raw;
  let body = split >= 0 ? raw.slice(split).trim() : '';
  const m = head.match(/^Subject: (.*(?:\r?\n[ \t].*)*)/m);
  const subject = m ? decodeWords(m[1].replace(/\r?\n[ \t]/g, ' ')) : '';
  const cte = (head.match(/^Content-Transfer-Encoding:\s*(\S+)/im)?.[1] ?? '').toLowerCase();
  if (cte === 'base64') body = Buffer.from(body.replace(/\s+/g, ''), 'base64').toString('utf8');
  if (cte === 'quoted-printable') {
    body = Buffer.from(body.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/gi, (_m, h) => String.fromCharCode(parseInt(h, 16))), 'latin1').toString('utf8');
  }
  return { subject, body };
}
const subjectOf = (file: string) => readMail(file).subject;

async function newMail(before: string[]): Promise<string[]> {
  await expect.poll(() => mailFiles().length, { timeout: 10_000 }).toBeGreaterThan(before.length);
  return mailFiles().filter((f) => !before.includes(f)).map(subjectOf);
}

/** Wait past the 3-second time trap. */
const passTimeTrap = (page: Page) => page.waitForTimeout(3500);

/** R5: the booking form has its own page; /contact/ only holds the contact form. */
const BOOK = '/book-appointment/';

/** R5: a blocked bot gets the generic thank-you (no reference) – same page as a real sign-up, nothing stored. */
async function expectSilentBlock(page: Page, statusId: string) {
  await expect(page).toHaveURL(/akd_status=sent/);
  await expect(page.locator(`#${statusId}`)).toContainText(/Thank you|on the list/);
  await expect(page.locator(`#${statusId}`)).not.toContainText('AKD-');
}

/** Y-m-d `days` from today (local), moved forward when it falls on a Sunday. */
function ymd(days: number, avoidSunday = true): string {
  const d = new Date();
  d.setDate(d.getDate() + days);
  if (avoidSunday && d.getDay() === 0) d.setDate(d.getDate() + 1);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
function nextSunday(): string {
  const d = new Date();
  d.setDate(d.getDate() + 7 + ((7 - d.getDay()) % 7));
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

async function fillBooking(page: Page, o: { name?: string; email?: string; phone?: string; date?: string; service?: string; consent?: boolean } = {}) {
  await page.fill('#akd-book-name', o.name ?? 'Jordan Test');
  await page.fill('#akd-book-email', o.email ?? 'jordan.test@example.com');
  await page.fill('#akd-book-phone', o.phone ?? '(415) 555-0132');
  await page.fill('#akd-book-preferred-date', o.date ?? ymd(3));
  if (o.service) await page.selectOption('#akd-book-service', o.service);
  if (o.consent !== false) await page.check('#akd-book-consent');
}

async function login(page: Page) {
  const user = process.env.WP_ADMIN_USER;
  const pass = process.env.WP_ADMIN_PASSWORD;
  test.skip(!user || !pass, 'needs WP_ADMIN_USER / WP_ADMIN_PASSWORD (QC)');
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user!);
  await page.fill('#user_pass', pass!);
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
}

/** Open the page and prove it came from the WP Super Cache copy (header + HTML comment). */
async function gotoCached(page: Page, url: string) {
  await page.request.get(url); // warm the cache if needed (no login cookie)
  const res = (await page.goto(url))!;
  expect(res.status()).toBe(200);
  expect(res.headers()['x-wp-super-cache'] ?? '', `${url} must be served from the cache`).toContain('Served supercache');
  expect(await res.text()).toMatch(/<!-- Cached page generated by WP-Super-Cache on [\d-]+ [\d:]+ -->/);
}

/** The result page carries a query (?akd_status=sent) and is never a cached copy. */
async function expectLiveResult(page: Page) {
  const res = await page.request.get(page.url().split('#')[0]);
  expect(res.headers()['x-wp-super-cache']).toBeUndefined();
  expect(await res.text()).not.toContain('Cached page generated by WP-Super-Cache');
}

async function jsonLd(page: Page): Promise<any[]> {
  const raw = await page.locator('script[type="application/ld+json"]').allTextContents();
  return raw.map((t) => JSON.parse(t));
}

/** Wait for finite CSS transitions/animations (scroll reveal) so axe does not measure half-faded colours. */
const settleAnimations = (page: Page) =>
  page.evaluate(() => Promise.race([
    Promise.all(document.getAnimations().filter((a) => a.effect?.getTiming().iterations !== Infinity).map((a) => a.finished.catch(() => undefined))),
    new Promise((res) => setTimeout(res, 3000)),
  ]));

// ---------------------------------------------------------------------------------------------
// T03 Elementor on SQLite + Kit
// ---------------------------------------------------------------------------------------------
test.describe('T03 Elementor on SQLite + Kit', () => {
  test('Kit CSS is loaded with Global Colors/Fonts and no Google Fonts request', async ({ page }) => {
    const googleFonts: string[] = [];
    page.on('request', (r) => {
      if (/fonts\.(googleapis|gstatic)\.com/.test(r.url())) googleFonts.push(r.url());
    });

    const res = await page.goto('/');
    expect(res?.status()).toBe(200);
    // T17: the Kit CSS is printed inline (style#elementor-post-<kit>-inline-css) instead of a separate file.
    await expect(page.locator(`link#elementor-post-${KIT_ID}-css, style#elementor-post-${KIT_ID}-inline-css`)).toHaveCount(1);
    await expect(page.locator('body')).toHaveClass(new RegExp(`elementor-kit-${KIT_ID}`));

    const vars = await page.evaluate(() => {
      const cs = getComputedStyle(document.body);
      return {
        primary: cs.getPropertyValue('--e-global-color-primary').trim().toUpperCase(),
        secondary: cs.getPropertyValue('--e-global-color-secondary').trim().toUpperCase(),
        heroFont: cs.getPropertyValue('--e-global-typography-akd-hero-font-family').trim(),
      };
    });
    expect(vars.primary).toBe('#0A7C88');
    expect(vars.secondary).toBe('#07646E');
    expect(vars.heroFont).toContain('Inter');
    expect(googleFonts).toEqual([]);
  });

  test('smoke page (draft) renders the Elementor heading', { tag: '@login' }, async ({ page }) => {
    const id = wp('post list --post_type=page --name=elementor-smoke --post_status=draft --field=ID');
    expect(id).toMatch(/^\d+$/);
    await login(page);
    await page.goto(`/?page_id=${id}&preview=true`);
    await expect(page.locator('.elementor-heading-title')).toHaveText('Elementor smoke test');
    await expect(page.locator('.e-con').first()).toBeVisible();
    // The button takes its background from the Primary Global Color.
    const bg = await page.locator('.elementor-button').first().evaluate((el) => getComputedStyle(el).backgroundColor);
    expect(bg).toBe('rgb(10, 124, 136)');
  });
});

// ---------------------------------------------------------------------------------------------
// T05 form foundation
// ---------------------------------------------------------------------------------------------
test.describe('T05 form foundation', () => {
  test('Inquiries admin list loads for the owner', { tag: '@login' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = logSize();
    await login(page);

    const res = await page.goto('/wp-admin/edit.php?post_type=akd_inquiry');
    expect(res?.status()).toBe(200);
    for (const col of ['Type', 'Name', 'Email', 'Service', 'Preferred date', 'Date']) {
      await expect(page.locator('#posts-filter thead th', { hasText: col }).first()).toBeVisible();
    }
    await expect(page.locator('#akd-type-filter')).toBeVisible();
    // No "Add New" for inquiries (create_posts = do_not_allow).
    await expect(page.locator('a.page-title-action')).toHaveCount(0);
    const filtered = await page.goto('/wp-admin/edit.php?post_type=akd_inquiry&akd_type=booking');
    expect(filtered?.status()).toBe(200);
    expect(logSize()).toBe(before);
  });

  test('inquiries are not reachable from the front end or the REST API', async ({ request }) => {
    expect((await request.get('/wp-json/wp/v2/akd_inquiry')).status()).toBe(404);
    const sitemap = await request.get('/wp-sitemap.xml');
    expect(await sitemap.text()).not.toContain('akd_inquiry');
  });
});

// ---------------------------------------------------------------------------------------------
// T06 booking form (S2-AC2, S2-AC11)
// ---------------------------------------------------------------------------------------------
test.describe('T06 booking form', () => {
  test('valid request: Thank you + signed ref, +1 booking record, admin email, server price', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Whitenrun');
    const mailBefore = mailFiles();

    await page.goto(BOOK + '?service=braces-aligners');
    await expect(page.locator('form#akd-booking-form')).toHaveCount(1);
    await expect(page.locator('#akd-book-service')).toHaveValue('braces-aligners');
    await expect(page.locator('#akd-book-estimate')).toHaveText('Starting from $4,800 – final price confirmed after your exam.');
    await expect(page.locator('#akd-book-phone')).toHaveAttribute('inputmode', 'tel');
    await expect(page.locator('label[for="akd-book-phone"]')).toContainText('(required)');
    // S2-AC11: all fields present.
    for (const f of ['#akd-book-name', '#akd-book-email', '#akd-book-phone', '#akd-book-service', '#akd-book-preferred-date', '#akd-book-notes', '#akd-book-consent']) {
      await expect(page.locator(f)).toHaveCount(1);
    }

    await fillBooking(page, { name: 'Jordan Whitenrun', phone: '+1 (415) 555-0132', service: 'teeth-whitening' });
    await expect(page.locator('#akd-book-estimate')).toHaveText('Starting from $350 – final price confirmed after your exam.');
    await page.fill('#akd-book-notes', 'Mornings work best for me.');
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');

    await expect(page).toHaveURL(/akd_status=sent.*#akd-booking$/);
    const status = page.locator('#akd-book-status[role="status"]');
    await expect(status).toContainText('Thank you');
    const ref = ((await status.textContent()) ?? '').match(/AKD-\d{4}\d+/)?.[0];
    expect(ref).toBeTruthy();
    expect(inquiryCountFor('Whitenrun')).toBe(before + 1);

    const id = wp(`post list --post_type=akd_inquiry --post_status=private --meta_key=akd_ref --meta_value=${ref} --field=ID`);
    expect(id).toMatch(/^\d+$/);
    expect(wp(`post meta get ${id} akd_inquiry_type`)).toBe('booking');
    expect(wp(`post meta get ${id} akd_phone`)).toBe('+14155550132');
    expect(wp(`post meta get ${id} akd_service_key`)).toBe('teeth-whitening');
    expect(wp(`post meta get ${id} akd_est_price`)).toBe('350');
    expect(wp(`post meta get ${id} akd_preferred_date`)).toMatch(/^\d{4}-\d{2}-\d{2}$/);

    const subjects = await newMail(mailBefore);
    expect(subjects).toContain(`[An Khang Dental] Appointment request – Teeth Whitening – ${ref}`);
  });

  test('invalid phones / past date / Sunday → English errors next to the field, no record', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Negbook');

    for (const phone of ['12345', '(155) 555-0132', 'abc']) {
      await page.goto(BOOK);
      await fillBooking(page, { name: 'Jordan Negbook', phone, service: 'check-up-cleaning' });
      await passTimeTrap(page);
      await page.click('#akd-booking-form button[type="submit"]');
      await expect(page).toHaveURL(/akd_status=error/);
      await expect(page.locator('#akd-book-phone-err')).toHaveText('Please enter a valid US phone number, for example (415) 555-0132.');
      await expect(page.locator('#akd-book-phone')).toHaveAttribute('aria-describedby', /akd-book-phone-err/);
      await expect(page.locator('#akd-book-phone')).toHaveAttribute('aria-invalid', 'true');
      await expect(page.locator('#akd-book-phone')).toHaveValue(phone); // entered value kept
      await expect(page.locator('#akd-book-status')).toContainText('Please fix 1 field');
    }

    // 415-555-0132 is accepted (no phone error); the past date is rejected.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', phone: '415-555-0132', date: ymd(-2, false), service: 'emergency-care' });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expect(page).toHaveURL(/akd_status=error/);
    await expect(page.locator('#akd-book-phone-err')).toHaveCount(0);
    await expect(page.locator('#akd-book-preferred-date-err')).toHaveText('Please choose a date from tomorrow onwards.');
    await expect(page.locator('#akd-book-service')).toHaveValue('emergency-care');

    // Sunday is rejected.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', date: nextSunday(), service: 'fillings-crowns' });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expect(page.locator('#akd-book-preferred-date-err')).toHaveText('We are closed on Sundays. Please choose Monday to Saturday.');

    expect(inquiryCountFor('Negbook')).toBe(before);
  });

  test('honeypot, time trap, bad nonce and array input: no record, no 500, no PHP log line', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Negbook');
    const log = logSize();

    // Honeypot filled → generic thank-you, nothing stored.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await page.evaluate(() => { (document.querySelector('#akd-booking-form [name="akd_website"]') as HTMLInputElement).value = 'http://spam.example'; });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-book-status');

    // R5: sent under 3 s → silent fake thank-you, nothing stored (bots learn nothing).
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await page.click('#akd-booking-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-book-status');

    // R5: forged time stamp → silent block.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await passTimeTrap(page);
    await page.evaluate(() => { (document.querySelector('#akd-booking-form [name="akd_ts"]') as HTMLInputElement).value = '1700000000.deadbeefdeadbeefdeadbeefdeadbeef'; });
    await page.click('#akd-booking-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-book-status');

    // R5: three links in the notes → silent block.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await page.fill('#akd-book-notes', 'See https://a.example and https://b.example and www.c-example.com now');
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-book-status');

    // Bad nonce.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await page.evaluate(() => { (document.querySelector('#akd-booking-form [name="_akd_nonce"]') as HTMLInputElement).value = 'bad'; });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expect(page.locator('#akd-book-status')).toContainText('session has expired');

    // email[]=x → treated as empty: no 500, English error next to the field.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning' });
    await page.evaluate(() => { (document.querySelector('#akd-booking-form [name="email"]') as HTMLInputElement).name = 'email[]'; });
    await passTimeTrap(page);
    const [resp] = await Promise.all([
      page.waitForResponse((r) => r.url().includes('admin-post.php')),
      page.click('#akd-booking-form button[type="submit"]'),
    ]);
    expect(resp.status()).toBeLessThan(500);
    await expect(page.locator('#akd-book-email-err')).toHaveText('Please enter your email address.');

    // akd_return[]=x → falls back to the home page on this site (no 500, no open redirect).
    // Consent left unticked so the request is rejected and no record is created.
    await page.goto(BOOK);
    await fillBooking(page, { name: 'Jordan Negbook', service: 'check-up-cleaning', consent: false });
    await page.evaluate(() => { (document.querySelector('#akd-booking-form [name="akd_return"]') as HTMLInputElement).name = 'akd_return[]'; });
    await passTimeTrap(page);
    const [resp2] = await Promise.all([
      page.waitForResponse((r) => r.url().includes('admin-post.php')),
      page.click('#akd-booking-form button[type="submit"]'),
    ]);
    expect(resp2.status()).toBeLessThan(500);
    // The 302 response arrives before the browser commits the redirect: wait for the URL itself.
    await expect.poll(() => new URL(page.url()).pathname).toBe('/');
    expect(new URL(page.url()).host).toBe('localhost:8882');

    expect(inquiryCountFor('Negbook')).toBe(before);
    expect(logSize()).toBe(log);
  });

  test('hand-made thank-you URL does not show an unsigned ref', async ({ page }) => {
    await page.goto(BOOK + '?akd_form=booking&akd_status=sent&akd_ref=AKD-202699999');
    await expect(page.locator('#akd-book-status')).toContainText('Thank you');
    await expect(page.locator('#akd-book-status')).not.toContainText('AKD-202699999');
    await page.goto(BOOK + '?akd_form=booking&akd_status=sent&akd_ref=AKD-202699999&akd_sig=0123456789abcdef0123456789abcdef');
    await expect(page.locator('#akd-book-status')).not.toContainText('AKD-202699999');
  });
});

// ---------------------------------------------------------------------------------------------
// T07 contact + newsletter (X-1, X-2). The accepted submissions are in "T17 forms on cached pages".
// ---------------------------------------------------------------------------------------------
test.describe('T07 contact form', () => {
  test('wrong email → English error next to the field, value kept, no record; honeypot / time trap → no record', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Negcontact');
    await page.goto('/contact/');
    await page.fill('#akd-contact-name', 'Morgan Negcontact');
    await page.fill('#akd-contact-email', 'not-an-email');
    await page.fill('#akd-contact-message', 'Short');
    await passTimeTrap(page);
    await page.click('#akd-contact-form button[type="submit"]');
    await expect(page).toHaveURL(/akd_status=error.*#akd-contact$/);
    await expect(page.locator('#akd-contact-email-err')).toHaveText('Please enter a valid email address, for example name@example.com.');
    await expect(page.locator('#akd-contact-email')).toHaveAttribute('aria-describedby', /akd-contact-email-err/);
    await expect(page.locator('#akd-contact-email')).toHaveValue('not-an-email');
    await expect(page.locator('#akd-contact-message-err')).toContainText('at least 20 characters');
    await expect(page.locator('#akd-contact-consent-err')).toBeVisible();
    await expect(page.locator('#akd-contact-status')).toContainText('Please fix 3 fields');

    // Honeypot.
    await page.goto('/contact/');
    await page.fill('#akd-contact-name', 'Spam Negcontact');
    await page.fill('#akd-contact-email', 'bot@example.com');
    await page.fill('#akd-contact-message', 'Buy cheap things now, best prices, click the link.');
    await page.check('#akd-contact-consent');
    await page.evaluate(() => { (document.querySelector('#akd-contact-form [name="akd_website"]') as HTMLInputElement).value = 'x'; });
    await passTimeTrap(page);
    await page.click('#akd-contact-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-contact-status');

    // Time trap (< 3 s) → R5: silent fake thank-you.
    await page.goto('/contact/');
    await page.fill('#akd-contact-name', 'Fast Negcontact');
    await page.fill('#akd-contact-email', 'fast@example.com');
    await page.fill('#akd-contact-message', 'A message that is long enough to pass the length check.');
    await page.check('#akd-contact-consent');
    await page.click('#akd-contact-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-contact-status');

    // R5: email header injection attempt (newline in the email field) → silent block.
    await page.goto('/contact/');
    await page.fill('#akd-contact-name', 'Inject Negcontact');
    await page.evaluate(() => {
      const f = document.querySelector('#akd-contact-email') as HTMLInputElement;
      f.type = 'hidden'; // a hidden input keeps CR/LF (text inputs strip them)
      f.value = 'x@example.com\r\nBcc: victim@example.com';
    });
    await page.fill('#akd-contact-message', 'A message that is long enough to pass the length check.');
    await page.check('#akd-contact-consent');
    await passTimeTrap(page);
    await page.click('#akd-contact-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-contact-status');

    // R5: zero-width / control characters in the message → silent block.
    await page.goto('/contact/');
    await page.fill('#akd-contact-name', 'Odd Negcontact');
    await page.fill('#akd-contact-email', 'odd@example.com');
    await page.fill('#akd-contact-message', 'Hel​lo th​ere, che​ap pi​lls on​line to​day.');
    await page.check('#akd-contact-consent');
    await passTimeTrap(page);
    await page.click('#akd-contact-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-contact-status');

    expect(inquiryCountFor('Negcontact')).toBe(before);
  });
});

test.describe('T07 newsletter (one row, footer)', () => {
  // R5 (bug 2): one row with a 12px gap from 480px; stacked (field above a full-width button) below 480px.
  for (const width of [360, 375, 768, 1280]) {
    test(`input and button: equal height, ${width < 480 ? 'stacked' : 'one row with a gap'} at ${width}px`, async ({ page }, info) => {
      desktopOnly(info.project.name);
      await page.setViewportSize({ width, height: 900 });
      await page.goto('/');
      const input = page.locator('#akd-nl-email');
      const button = page.locator('#akd-newsletter-form button[type="submit"]');
      await input.scrollIntoViewIfNeeded();
      const a = await input.boundingBox();
      const b = await button.boundingBox();
      expect(a && b).toBeTruthy();
      expect(Math.abs(a!.height - b!.height)).toBeLessThanOrEqual(0.5);
      expect(b!.height).toBeGreaterThanOrEqual(48);
      if (width < 480) {
        expect(b!.y).toBeGreaterThanOrEqual(a!.y + a!.height + 8); // button below the field
        expect(Math.abs(a!.width - b!.width)).toBeLessThanOrEqual(1); // full width
      } else {
        expect(Math.abs(a!.y - b!.y)).toBeLessThanOrEqual(2);
        expect(b!.x).toBeGreaterThanOrEqual(a!.x + a!.width + 8); // button to the right, with a gap
        expect(a!.width).toBeGreaterThanOrEqual(200);
      }
      // Label "Email address" sits above the row.
      const label = await page.locator('label[for="akd-nl-email"]').boundingBox();
      expect(label!.y + label!.height).toBeLessThanOrEqual(a!.y + 1);
    });
  }

  test('honeypot / time trap → no record', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const other = `akd-bot-${Date.now()}@example.com`;
    await page.goto('/');
    await page.fill('#akd-nl-email', other);
    await page.evaluate(() => { (document.querySelector('#akd-newsletter-form [name="akd_website"]') as HTMLInputElement).value = 'x'; });
    await passTimeTrap(page);
    await page.click('#akd-newsletter-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-nl-status');
    await page.goto('/');
    await page.fill('#akd-nl-email', other);
    await page.click('#akd-newsletter-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-nl-status');
    expect(inquiryCountByEmail(other)).toBe(0);
  });
});

// ---------------------------------------------------------------------------------------------
// T08 child theme
// ---------------------------------------------------------------------------------------------
test.describe('T08 child theme: header, footer, action bar, 404, fonts', () => {
  const pages = ['/', '/contact/', NOT_FOUND];

  test('footer demo line once, one <main>, skip link to #main, header/footer from akd-child', async ({ page }) => {
    for (const p of pages) {
      await page.goto(p);
      await expect(page.locator('footer.akd-footer')).toHaveCount(1);
      await expect(page.locator('header.akd-header')).toHaveCount(1);
      await expect(page.getByText('Portfolio demo website', { exact: false })).toHaveCount(1);
      await expect(page.locator('main')).toHaveCount(1);
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('a.akd-skip')).toHaveAttribute('href', '#main');
      await expect(page.locator('#main')).toHaveCount(1);
    }
  });

  test('404 page: status 404, English text, "Back to home", one-row search', async ({ page }) => {
    const res = await page.goto(NOT_FOUND);
    expect(res?.status()).toBe(404);
    await expect(page.locator('h1')).toHaveText("We couldn't find that page");
    await expect(page.getByRole('link', { name: 'Back to home' })).toBeVisible();
    const a = await page.locator('#akd-404-search').boundingBox();
    const b = await page.locator('.akd-notfound__search button').boundingBox();
    expect(Math.abs(a!.y - b!.y)).toBeLessThanOrEqual(2);
    expect(Math.abs(a!.height - b!.height)).toBeLessThanOrEqual(0.5);
  });

  test('call + WhatsApp fixed at the bottom on mobile, hidden on desktop (S2-AC12)', async ({ page }) => {
    await page.goto('/');
    const tel = page.locator('.akd-actionbar a[href^="tel:"]');
    const wa = page.locator('.akd-actionbar a[href*="wa.me"]');
    const width = page.viewportSize()!.width;
    if (width <= 767) {
      await expect(tel).toBeVisible();
      await expect(wa).toBeVisible();
      await expect(wa).toHaveAttribute('target', '_blank');
      await expect(wa).toHaveAttribute('rel', /noopener/);
      expect(await page.locator('.akd-actionbar').evaluate((el) => getComputedStyle(el).position)).toBe('fixed');
    } else {
      await expect(tel).toBeHidden();
      await expect(wa).toBeHidden();
    }
  });

  test('Inter self-hosted, no horizontal scroll', async ({ page }) => {
    const fonts: string[] = [];
    page.on('request', (r) => {
      if (r.resourceType() === 'font') fonts.push(r.url());
    });
    for (const p of pages) {
      await page.goto(p, { waitUntil: 'networkidle' });
      const m = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth }));
      expect(m.sw, `${p} scrollWidth`).toBeLessThanOrEqual(m.iw);
    }
    expect(fonts.some((u) => u.includes('/akd-child/assets/fonts/inter-var-latin.woff2'))).toBe(true);
    expect(await page.evaluate(() => document.fonts.check('16px Inter'))).toBe(true);
  });
});

// ---------------------------------------------------------------------------------------------
// T09 templates (S2-AC5, S2-AC6, S2-AC7)
// ---------------------------------------------------------------------------------------------
test.describe('T09 Elementor templates', () => {
  test('5 container templates, all published Elementor data: Containers only, no hex, no hard-coded font', async () => {
    const out = wp('eval-file sites/an-khang-dental/seed/tools/check-elementor.php');
    expect(out).toContain('PASS container templates: 5 (AKD Book CTA, AKD Doctor Card, AKD FAQ, AKD Hero, AKD Service Card)');
    expect(out).not.toContain('FAIL');
    expect(out.trim().endsWith('ok')).toBe(true);
  });
});

// ---------------------------------------------------------------------------------------------
// T10 Home (S2-AC16, X-4)
// ---------------------------------------------------------------------------------------------
test.describe('T10 Home', () => {
  test('static front page, one H1, 6 services, 4 reasons, 3 dentists, price table, 3 reviews, 6 FAQ, map facade, CTA', async ({ page }) => {
    expect(wp('option get show_on_front')).toBe('page');
    await page.goto('/');
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('.akd-hero').getByRole('link', { name: 'Book an appointment' })).toHaveAttribute('href', '/book-appointment/');
    await expect(page.locator('.akd-service-card')).toHaveCount(6);
    await expect(page.locator('.akd-why-item')).toHaveCount(4);
    await expect(page.locator('.akd-doctor-card')).toHaveCount(3);
    await expect(page.locator('.akd-price-table')).toHaveCount(1);
    await expect(page.locator('.akd-quote-card')).toHaveCount(3);
    await expect(page.locator('.akd-faq details')).toHaveCount(6);
    await expect(page.locator('[data-akd-map]')).toHaveCount(1);
    await expect(page.locator('.akd-cta-band')).toHaveCount(1);
    await expect(page.locator('.akd-hero.akd-reveal, .akd-hero .akd-reveal')).toHaveCount(0);
    for (const slug of ['braces-aligners', 'dental-implants', 'teeth-whitening']) {
      await expect(page.locator(`.akd-service-card a[href="/services/${slug}/"]`)).toHaveCount(1);
    }
    for (const key of ['check-up-cleaning', 'fillings-crowns', 'emergency-care']) {
      await expect(page.locator(`.akd-service-card a[href="/book-appointment/?service=${key}"]`)).toHaveCount(1);
    }
  });

  test('hero image: eager, fetchpriority high, srcset; desktop: as tall as the copy, ≥ 45 % wide', async ({ page }) => {
    await page.goto('/');
    const img = page.locator('.akd-hero__img img');
    await expect(img).toHaveAttribute('fetchpriority', 'high');
    await expect(img).not.toHaveAttribute('loading', 'lazy');
    await expect(img).toHaveAttribute('srcset', /1024w/);
    const width = page.viewportSize()!.width;
    if (width >= 1024) {
      const a = (await img.boundingBox())!;
      const t = (await page.locator('.akd-hero__copy').boundingBox())!;
      const wrap = (await page.locator('.akd-hero > .e-con-inner').boundingBox())!;
      expect(a.height / t.height).toBeGreaterThanOrEqual(0.9);
      expect(a.width).toBeGreaterThanOrEqual(0.45 * wrap.width);
    } else {
      // Below 1024 px the image sits above the copy.
      const a = (await img.boundingBox())!;
      const h = (await page.locator('.akd-hero h1').boundingBox())!;
      expect(a.y).toBeLessThan(h.y);
    }
    const m = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth }));
    expect(m.sw).toBeLessThanOrEqual(m.iw);
  });
});

// ---------------------------------------------------------------------------------------------
// T11 Services and Pricing (S2-AC17, S2-AC18)
// ---------------------------------------------------------------------------------------------
test.describe('T11 Services and Pricing', () => {
  test('/services/: 6 cards, 3 detail links, one H1', async ({ page }) => {
    const res = await page.goto('/services/');
    expect(res?.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('.akd-service-card')).toHaveCount(6);
    await expect(page.locator('.akd-service-card a[href^="/services/"]')).toHaveCount(3);
  });

  // R5 (bug 3): tabs.js – WAI-ARIA tabs from 768px, a disclosure accordion (buttons + aria-expanded) below.
  test('/pricing/: 4 tabs (≥768) or 4 toggles (<768) that open AND close, keyboard, USD prices', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
    const res = await page.goto('/pricing/');
    expect(res?.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    const width = page.viewportSize()!.width;
    if (width >= 768) {
      const tabs = page.locator('.akd-tabs [role="tab"]:visible');
      await expect(tabs).toHaveCount(4);
      await expect(page.locator('.akd-tabs [role="tablist"]')).toHaveCount(1);
      await expect(tabs.nth(0)).toHaveAttribute('aria-selected', 'true');
      await expect(tabs.nth(0)).toHaveAttribute('tabindex', '0');
      await expect(tabs.nth(1)).toHaveAttribute('tabindex', '-1');
      await tabs.nth(3).click();
      await expect(tabs.nth(3)).toHaveAttribute('aria-selected', 'true');
      await expect(tabs.nth(0)).toHaveAttribute('aria-selected', 'false');
      await expect(page.locator('.akd-tabs [role="tabpanel"]:visible')).toContainText('$3,200');
      // Keyboard: Home → first tab selected and focused; ArrowRight → second.
      await tabs.nth(3).focus();
      await page.keyboard.press('Home');
      await expect(tabs.nth(0)).toHaveAttribute('aria-selected', 'true');
      await expect(tabs.nth(0)).toBeFocused();
      await page.keyboard.press('ArrowRight');
      await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
      await expect(tabs.nth(1)).toBeFocused();
      const panelId = await tabs.nth(1).getAttribute('aria-controls');
      await expect(page.locator(`#${panelId}`)).toBeVisible();
      await expect(page.locator(`#${panelId}`)).toHaveAttribute('aria-labelledby', (await tabs.nth(1).getAttribute('id'))!);
    } else {
      const toggles = page.locator('.akd-tabs [aria-expanded]:visible');
      await expect(toggles).toHaveCount(4);
      await expect(page.locator('.akd-tabs [role="tab"]')).toHaveCount(0);
      const first = toggles.nth(0);
      await expect(first).toContainText('Preventive');
      await expect(first).toHaveAttribute('aria-expanded', 'true');
      const panel = page.locator(`#${await first.getAttribute('aria-controls')}`);
      await expect(panel).toBeVisible();
      // The bug: tapping the open "Preventive" did nothing. Now it closes, and opens again.
      await first.click();
      await expect(first).toHaveAttribute('aria-expanded', 'false');
      await expect(panel).toBeHidden();
      await first.click();
      await expect(first).toHaveAttribute('aria-expanded', 'true');
      await expect(panel).toBeVisible();
      // Keyboard: Enter on the 4th opens it (several may be open), Space closes it.
      const last = toggles.nth(3);
      await last.focus();
      await page.keyboard.press('Enter');
      await expect(last).toHaveAttribute('aria-expanded', 'true');
      await expect(page.locator(`#${await last.getAttribute('aria-controls')}`)).toContainText('$3,200');
      await expect(first).toHaveAttribute('aria-expanded', 'true');
      await page.keyboard.press('Space');
      await expect(last).toHaveAttribute('aria-expanded', 'false');
    }
    const html = await page.content();
    for (const price of ['$95', '$350', '$3,200']) expect(html).toContain(price);
    expect(errors).toEqual([]);
  });

  test('FAQ / service Q&A accordions open and close (native details)', async ({ page }) => {
    for (const u of ['/', '/services/dental-implants/']) {
      await page.goto(u);
      const item = page.locator('.akd-faq details, .akd-qa details').first();
      const summary = item.locator('summary');
      await summary.scrollIntoViewIfNeeded();
      const wasOpen = await item.evaluate((d) => (d as HTMLDetailsElement).open);
      await summary.click();
      await expect.poll(() => item.evaluate((d) => (d as HTMLDetailsElement).open)).toBe(!wasOpen);
      await summary.click();
      await expect.poll(() => item.evaluate((d) => (d as HTMLDetailsElement).open)).toBe(wasOpen);
      await summary.focus();
      await page.keyboard.press('Enter');
      await expect.poll(() => item.evaluate((d) => (d as HTMLDetailsElement).open)).toBe(!wasOpen);
    }
  });
});

// ---------------------------------------------------------------------------------------------
// T12 service pages (S2-AC17, X-5). The accepted booking is in "T17 forms on cached pages".
// ---------------------------------------------------------------------------------------------
test.describe('T12 service pages', () => {
  const services: Record<string, string> = { 'braces-aligners': '$4,800', 'dental-implants': '$3,200', 'teeth-whitening': '$350' };

  // BE-AKD-02: the catalog is the Service posts (6 published); 3 have their own page, the other 3 are
  // catalog-only (booking form + prices) and their URL is a 404.
  test('3 services with a page (6 in the catalog, the others 404); each page: shared template, one H1, one booking form with the service preselected', async ({ page, request }) => {
    expect(wp('post list --post_type=akd_service --post_status=publish --format=count')).toBe('6');
    expect(wp('post list --post_type=akd_service --post_status=publish --meta_key=akd_detail_page --meta_value=1 --format=count')).toBe('3');
    for (const slug of ['check-up-cleaning', 'fillings-crowns', 'emergency-care']) {
      expect((await request.get(`/services/${slug}/`)).status(), slug).toBe(404);
    }
    for (const [slug, price] of Object.entries(services)) {
      const res = await page.goto(`/services/${slug}/`);
      expect(res?.status()).toBe(200);
      await expect(page.locator('body')).toHaveClass(/single-akd_service/);
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('form#akd-booking-form')).toHaveCount(1);
      await expect(page.locator('#book form#akd-booking-form')).toHaveCount(1);
      await expect(page.locator('#akd-book-service')).toHaveValue(slug);
      await expect(page.locator('#akd-book-estimate')).toHaveText(`Starting from ${price} – final price confirmed after your exam.`);
      await expect(page.locator('.akd-qa details')).toHaveCount(3);
      await expect(page.locator('.akd-related .akd-service-card')).toHaveCount(2);
    }
  });

  test('booking on /services/dental-implants/ with a past date → English error, no record', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Implantneg');
    await page.goto('/services/dental-implants/');
    await fillBooking(page, { name: 'Casey Implantneg', date: ymd(-2, false) });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expect(page).toHaveURL(/\/services\/dental-implants\/\?.*akd_status=error/);
    await expect(page.locator('#akd-book-status')).toContainText('Please fix');
    await expect(page.locator('#akd-book-preferred-date-err')).toHaveText('Please choose a date from tomorrow onwards.');
    await expect(page.locator('#akd-book-service')).toHaveValue('dental-implants');
    expect(inquiryCountFor('Implantneg')).toBe(before);
  });
});

// ---------------------------------------------------------------------------------------------
// QC-BACKEND BE-AKD-01…03: clinic details, prices and business wording come from one source
// (Settings → An Khang Dental settings, Service meta, News page); pages print the values.
// ---------------------------------------------------------------------------------------------
test.describe('QC-BACKEND one source for business data', () => {
  test('no raw data shortcode on any page; prices, phone and News heading printed from their source', async ({ page }) => {
    const core = wp('eval-file sites/an-khang-dental/seed/tools/check-core.php');
    expect(core.trim().endsWith('ok'), core).toBe(true);
    for (const u of MAIN_URLS) {
      await page.goto(u);
      expect(await page.content(), u).not.toContain('[akd_');
    }
    await page.goto('/pricing/');
    const pricing = await page.content();
    for (const price of ['$95', '$45', '$350', '$199', '$4,800', '$5,500', '$3,200', '$1,100', '$180', '$120']) expect(pricing).toContain(price);
    await page.goto('/');
    await expect(page.locator('.akd-cta-band a[href="tel:+14085550142"]').first()).toHaveText('(408) 555-0142');
    await page.goto('/news/');
    await expect(page.locator('h1#akd-news-title')).toHaveText('Dental tips & news');
    await expect(page.locator('section[aria-labelledby="akd-news-title"] .akd-lead')).toHaveCount(1);
  });
});

// ---------------------------------------------------------------------------------------------
// T13 remaining pages, menus, authors (S2-AC15, S2-AC19)
// ---------------------------------------------------------------------------------------------
test.describe('T13 remaining pages, menus, authors', () => {
  test('content counts and fictional authors', async () => {
    expect(wp('post list --post_type=post --post_status=publish --format=count')).toBe('3');
    expect(wp('post list --post_type=page --post_status=publish --format=count')).toBe('10'); // R5: + Book an appointment
    expect(wp('user list --role=author --format=count')).toBe('2');
    const authors = wp('eval-file sites/an-khang-dental/seed/tools/check-authors.php');
    expect(authors).not.toContain('FAIL');
    expect(authors.trim().endsWith('ok')).toBe(true);
  });

  test('every page: 200, one H1, demo footer once; posts: no comment form; ?author=1 → 404', async ({ page, request }) => {
    for (const u of MAIN_URLS) {
      const res = await page.goto(u);
      expect(res?.status(), u).toBe(200);
      await expect(page.locator('h1'), u).toHaveCount(1);
      await expect(page.getByText('Portfolio demo website', { exact: false }), u).toHaveCount(1);
    }
    await page.goto('/news/');
    const posts = page.locator('.akd-post-card__title a');
    await expect(posts).toHaveCount(3);
    for (const href of await posts.evaluateAll((as) => as.map((a) => (a as HTMLAnchorElement).getAttribute('href')!))) {
      const res = await page.goto(href);
      expect(res?.status()).toBe(200);
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('#respond, .comment-form, #comments')).toHaveCount(0);
    }
    expect((await request.get('/?author=1', { maxRedirects: 0 })).status()).toBe(404);
  });

  test('menus: main menu with Services submenu, footer menu', async ({ page }) => {
    await page.goto('/');
    const width = page.viewportSize()!.width;
    const nav = width >= 1024 ? page.locator('.akd-nav') : page.locator('.akd-footer');
    for (const label of ['Home', 'Services', 'Pricing', 'Our Team', 'About', 'News', 'Contact']) {
      await expect(nav.getByRole('link', { name: label, exact: true }).first()).toBeAttached();
    }
    await expect(page.locator('.akd-nav .sub-menu a[href$="/services/braces-aligners/"]')).toHaveCount(1);
    for (const label of ['About this project', 'Privacy Policy']) {
      await expect(page.locator('.akd-footer__menu').getByRole('link', { name: label })).toHaveCount(1);
    }
  });

  // R5 (bug 1): one form per page – /contact/ holds only the contact form plus a card to /book-appointment/.
  test('/contact/: only the contact form + a "Book an appointment" card; no Google Maps request until "Load map", then a lazy iframe with a title', async ({ page }) => {
    const maps: string[] = [];
    page.on('request', (r) => {
      if (/google\.[a-z.]+\/maps/.test(r.url())) maps.push(r.url());
    });
    await page.goto('/contact/', { waitUntil: 'networkidle' });
    await expect(page.locator('form#akd-booking-form')).toHaveCount(0);
    await expect(page.locator('form#akd-contact-form')).toHaveCount(1);
    await expect(page.locator('form.akd-form:not(#akd-newsletter-form)')).toHaveCount(1);
    await expect(page.locator('.akd-book-note a[href="/book-appointment/"]')).toHaveCount(1);
    await expect(page.locator('a[href*="#book"]')).toHaveCount(0);
    await expect(page.locator('iframe')).toHaveCount(0);
    expect(maps).toEqual([]);
    await page.getByRole('button', { name: 'Load map' }).click();
    const frame = page.locator('[data-akd-map] iframe');
    await expect(frame).toHaveCount(1);
    await expect(frame).toHaveAttribute('loading', 'lazy');
    await expect(frame).toHaveAttribute('title', /An Khang Dental/);
  });

  test('/book-appointment/: one H1, only the booking form (at #book), link back to Contact, by the fictional author', async ({ page }) => {
    const res = await page.goto(BOOK);
    expect(res?.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('h1')).toHaveText('Book an appointment');
    await expect(page.locator('#book form#akd-booking-form')).toHaveCount(1);
    await expect(page.locator('form#akd-contact-form')).toHaveCount(0);
    await expect(page.locator('.akd-contact-aside a[href="/contact/"]')).toHaveCount(1);
    const id = wp('post list --post_type=page --name=book-appointment --field=ID');
    expect(wp(`post get ${id} --field=post_author`)).toBe(wp('user get linh.nguyen --field=ID'));
    // Header "Book now" goes here.
    await expect(page.locator('header.akd-header a[href$="/book-appointment/"]').first()).toBeAttached();
  });

  test('legacy /contact/#book and /contact/?service=x land on /book-appointment/ (service kept)', async ({ page, request }) => {
    await page.goto('/contact/#book');
    await expect.poll(() => new URL(page.url()).pathname).toBe(BOOK);
    await expect(page.locator('form#akd-booking-form')).toHaveCount(1);
    await page.goto('/contact/?service=dental-implants#book');
    await expect.poll(() => new URL(page.url()).pathname).toBe(BOOK);
    await expect(page.locator('#akd-book-service')).toHaveValue('dental-implants');
    const r = await request.get('/contact/?service=teeth-whitening', { maxRedirects: 0 });
    expect(r.status()).toBe(301);
    expect(r.headers()['location']).toMatch(/\/book-appointment\/\?service=teeth-whitening$/);
    // Plain /contact/ stays put.
    await page.goto('/contact/');
    await page.waitForTimeout(300);
    expect(new URL(page.url()).pathname).toBe('/contact/');
  });

  test('no link on the main pages points to the old /contact/#book', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of MAIN_URLS) {
      await page.goto(u);
      await expect(page.locator('a[href*="contact/#book"], a[href*="contact/?service="]'), u).toHaveCount(0);
    }
  });
});

// ---------------------------------------------------------------------------------------------
// T14 SEO and schema (C-5, S2-AC14)
// ---------------------------------------------------------------------------------------------
test.describe('T14 SEO and schema', () => {
  test('every URL + 404: one meta description (≤ 155 chars), a title, one canonical (not on 404), og:title', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of [...MAIN_URLS, NOT_FOUND]) {
      await page.goto(u);
      const desc = page.locator('meta[name="description"]');
      await expect(desc, u).toHaveCount(1);
      const content = (await desc.getAttribute('content')) ?? '';
      expect(content.trim().length, u).toBeGreaterThan(20);
      expect(content.length, u).toBeLessThanOrEqual(155);
      expect((await page.title()).trim(), u).not.toBe('');
      await expect(page.locator('link[rel="canonical"]'), u).toHaveCount(u === NOT_FOUND ? 0 : 1);
      await expect(page.locator('meta[property="og:title"]'), u).toHaveCount(1);
      await expect(page.locator('html'), u).toHaveAttribute('lang', 'en-US');
    }
  });

  test('Home and Contact: Dentist JSON-LD with address, telephone, ≥ 2 opening hours, geo, image', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of ['/', '/contact/']) {
      await page.goto(u);
      const dentist = (await jsonLd(page)).find((g) => [].concat(g['@type']).includes('Dentist' as never));
      expect(dentist, u).toBeTruthy();
      expect(dentist.address['@type']).toBe('PostalAddress');
      expect(dentist.address.streetAddress).toBe('245 Mission Ridge Road');
      expect(dentist.telephone).toBe('+14085550142');
      expect(dentist.openingHoursSpecification.length).toBeGreaterThanOrEqual(2);
      expect(dentist.priceRange).toBe('$$');
      expect(dentist.geo['@type']).toBe('GeoCoordinates');
      expect(dentist.image).toMatch(/^http/);
    }
    // Same data as the footer (one source).
    await expect(page.locator('.akd-footer__address')).toContainText('245 Mission Ridge Road');
  });

  test('service pages: BreadcrumbList + FAQPage matching the visible questions', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const slug of ['braces-aligners', 'dental-implants', 'teeth-whitening']) {
      await page.goto(`/services/${slug}/`);
      const graphs = await jsonLd(page);
      const crumbs = graphs.find((g) => g['@type'] === 'BreadcrumbList');
      expect(crumbs.itemListElement.map((i: any) => i.name)).toEqual(['Home', 'Services', await page.locator('h1').innerText()]);
      const faq = graphs.find((g) => g['@type'] === 'FAQPage');
      expect(faq.mainEntity.length).toBe(3);
      for (const q of faq.mainEntity) await expect(page.getByText(q.name, { exact: true }).first()).toBeAttached();
    }
  });

  test('sitemap: services listed; no inquiries, users or attachments; robots.txt; permalinks; form result is noindex', async ({ page, request }, info) => {
    desktopOnly(info.project.name);
    expect(wp('option get permalink_structure')).toBe('/%postname%/');
    const index = await (await request.get('/wp-sitemap.xml')).text();
    expect(index).toContain('akd_service');
    expect(index).not.toContain('akd_inquiry');
    expect(index).not.toContain('users');
    expect(index).not.toContain('attachment');
    const services = await (await request.get('/wp-sitemap-posts-akd_service-1.xml')).text();
    expect((services.match(/<loc>/g) ?? []).length).toBe(3);
    expect((await request.get('/wp-sitemap-users-1.xml')).status()).toBe(404);
    expect((await request.get('/robots.txt')).status()).toBe(200);
    const pagesMap = await (await request.get('/wp-sitemap-posts-page-1.xml')).text();
    expect(pagesMap).toContain('/book-appointment/');
    expect(pagesMap).not.toContain('#book');
    await page.goto('/contact/?akd_status=sent&akd_form=contact');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    await page.goto('/contact/');
    await expect(page.locator('meta[name="robots"]')).not.toHaveAttribute('content', /noindex/);
  });
});

// ---------------------------------------------------------------------------------------------
// T15 motion (X-3)
// ---------------------------------------------------------------------------------------------
test.describe('T15 motion', () => {
  test('files: motion.js < 3 KB, deferred; no background-attachment; no animation library', async ({ page }) => {
    const js = path.join(SITE_ROOT, 'wp-content/themes/akd-child/assets/js');
    expect(fs.statSync(path.join(js, 'motion.js')).size).toBeLessThan(3072);
    expect(fs.readdirSync(js).sort()).toEqual(['accordion.js', 'map-facade.js', 'motion.js', 'tabs.js']); // own small scripts only (R5: tabs.js for Pricing)
    expect(fs.readFileSync(path.join(SITE_ROOT, 'wp-content/themes/akd-child/assets/css/main.css'), 'utf8')).not.toContain('background-attachment');
    await page.goto('/');
    await expect(page.locator('script#akd-child-motion-js')).toHaveAttribute('defer', '');
  });

  test('Back to top: hidden at the top, visible after 1200 px, returns to 0 and focuses #main', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });
    const btn = page.getByRole('button', { name: 'Back to top' });
    await expect(btn).toBeHidden();
    await page.evaluate(() => window.scrollTo(0, 1200));
    await expect(btn).toBeVisible();
    const box = (await btn.boundingBox())!;
    expect(box.width).toBeGreaterThanOrEqual(44);
    expect(box.height).toBeGreaterThanOrEqual(44);
    if (page.viewportSize()!.width <= 767) {
      // Sits above the action bar, never on top of it.
      const bar = (await page.locator('.akd-actionbar').boundingBox())!;
      expect(box.y + box.height).toBeLessThanOrEqual(bar.y);
    }
    await btn.click();
    await expect.poll(() => page.evaluate(() => window.scrollY), { timeout: 5_000 }).toBe(0);
    expect(await page.evaluate(() => document.activeElement?.id)).toBe('main');
  });

  test('reveal: html.akd-js, items fade in when scrolled to; the hero image is never revealed', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveClass(/akd-js/);
    const hero = page.locator('img[fetchpriority="high"]').first();
    expect(await hero.evaluate((img) => !!img.closest('.akd-reveal'))).toBe(false);
    expect(await hero.evaluate((img) => getComputedStyle(img).opacity)).toBe('1');
    const card = page.locator('.akd-doctor-card.akd-reveal').first();
    await card.scrollIntoViewIfNeeded();
    await expect(card).toHaveClass(/is-in/);
    await expect.poll(() => card.evaluate((el) => getComputedStyle(el).opacity)).toBe('1');
  });

  test('parallax moves the photo layer on desktop (translate3d, ≤ 15 %)', async ({ page }) => {
    test.skip(page.viewportSize()!.width < 1024 || page.context().browser()?.browserType().name() !== 'chromium', 'parallax only ≥ 1024 px with a mouse (Chrome)');
    await page.goto('/', { waitUntil: 'networkidle' });
    const bg = page.locator('.akd-why .akd-parallax__bg');
    await bg.evaluate((el) => el.closest('.akd-parallax')!.scrollIntoView({ block: 'end' }));
    await page.waitForTimeout(200);
    const a = await bg.evaluate((el) => getComputedStyle(el).transform);
    await page.mouse.wheel(0, 300);
    await page.waitForTimeout(300);
    const b = await bg.evaluate((el) => getComputedStyle(el).transform);
    expect(a).not.toBe(b);
    const shift = await bg.evaluate((el) => Math.abs(new DOMMatrix(getComputedStyle(el).transform).m42) / el.closest('.akd-parallax')!.getBoundingClientRect().height);
    expect(shift).toBeLessThanOrEqual(0.15);
  });

  test('a focused text field hides the mobile action bar (akd-typing)', async ({ page }) => {
    await page.goto(BOOK, { waitUntil: 'networkidle' });
    await page.locator('#akd-book-name').focus();
    await expect(page.locator('html')).toHaveClass(/akd-typing/);
    if (page.viewportSize()!.width <= 767) {
      await expect.poll(() => page.locator('.akd-actionbar').evaluate((el) => el.getBoundingClientRect().top >= window.innerHeight - 1)).toBe(true);
    }
    await page.locator('#akd-book-consent').focus();
    await expect(page.locator('html')).not.toHaveClass(/akd-typing/);
  });

  test.describe('reduced motion', () => {
    test.use({ reducedMotion: 'reduce' });

    test('no reveal, no parallax, no zoom; instant Back to top; hero image always visible', async ({ page }) => {
      await page.goto('/', { waitUntil: 'networkidle' });
      await expect(page.locator('html')).not.toHaveClass(/akd-js/);
      const opacities = await page.locator('.akd-reveal').evaluateAll((els) => els.map((el) => getComputedStyle(el).opacity));
      expect(opacities.length).toBeGreaterThan(10);
      expect(new Set(opacities)).toEqual(new Set(['1']));
      expect(await page.locator('img[fetchpriority="high"]').first().evaluate((img) => getComputedStyle(img).opacity)).toBe('1');
      const bg = page.locator('.akd-why .akd-parallax__bg');
      await bg.scrollIntoViewIfNeeded();
      await page.mouse.wheel(0, 300);
      await page.waitForTimeout(300);
      expect(await bg.evaluate((el) => getComputedStyle(el).transform)).toBe('none');
      await page.goto('/news/', { waitUntil: 'networkidle' });
      const card = page.locator('.akd-post-card').first();
      await card.hover();
      expect(await card.locator('img').evaluate((img) => getComputedStyle(img).transform)).toBe('none');
      expect(await card.evaluate((el) => getComputedStyle(el).transform)).toBe('none');
      await page.evaluate(() => window.scrollTo(0, 1200));
      await page.getByRole('button', { name: 'Back to top' }).click();
      expect(await page.evaluate(() => window.scrollY)).toBe(0);
    });
  });
});

// ---------------------------------------------------------------------------------------------
// T16 responsive and accessibility (C-1, C-4, S2-AC9)
// ---------------------------------------------------------------------------------------------
test.describe('T16 responsive and accessibility', () => {
  test('every URL + 404: no horizontal scroll, img alt, labelled fields, ≥ 16 px text on mobile', async ({ page }) => {
    test.setTimeout(180_000);
    const mobile = page.viewportSize()!.width < 768;
    for (const u of [...MAIN_URLS, NOT_FOUND]) {
      await page.goto(u, { waitUntil: 'networkidle' });
      const r = await page.evaluate((isMobile) => {
        const visible = (el: Element) => (el as HTMLElement).checkVisibility?.({ visibilityProperty: true } as any) ?? true;
        const noAlt = [...document.images].filter((i) => !i.hasAttribute('alt')).map((i) => i.src);
        const unlabelled = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')]
          .filter((el) => !el.closest('.akd-hp'))
          .filter((el) => !(el as HTMLInputElement).labels?.length && !el.getAttribute('aria-label') && !el.getAttribute('aria-labelledby'))
          .map((el) => el.id || el.getAttribute('name'));
        const small: string[] = [];
        if (isMobile) {
          document.querySelectorAll('main p, main li, main td, main th, main label, main a, main span, main button, main input, main select, main textarea, footer p, footer a, footer td, footer th').forEach((el) => {
            if (![...el.childNodes].some((n) => n.nodeType === 3 && n.textContent!.trim())) return;
            if (!visible(el) || el.closest('.akd-sr-only, .screen-reader-text')) return;
            const fs = parseFloat(getComputedStyle(el).fontSize);
            if (fs < 16) small.push(`${el.tagName} ${fs}px ${el.textContent!.trim().slice(0, 30)}`);
          });
        }
        return { over: document.documentElement.scrollWidth - window.innerWidth, noAlt, unlabelled, small };
      }, mobile);
      expect(r.over, `${u} overflow`).toBeLessThanOrEqual(0);
      expect(r.noAlt, `${u} img without alt`).toEqual([]);
      expect(r.unlabelled, `${u} fields without label`).toEqual([]);
      expect(r.small, `${u} text < 16 px`).toEqual([]);
    }
  });

  test.describe('axe (reduced motion)', () => {
    // Reduced motion: nothing fades in, so axe measures the final colours (no half-faded cards).
    test.use({ reducedMotion: 'reduce' });

    test('every URL + 404 + form error and thank-you states: axe 0 serious/critical', async ({ page }, info) => {
      test.skip(!['mobile-375', 'desktop-1280', 'firefox-1280', 'webkit-1280'].includes(info.project.name), 'axe at 375 and 1280');
      test.setTimeout(240_000);
      const states = [BOOK + '?akd_form=booking&akd_status=sent', '/contact/?akd_form=contact&akd_status=sent', '/?akd_form=newsletter&akd_status=sent'];
      for (const u of [...MAIN_URLS, NOT_FOUND, ...states]) {
        await page.goto(u, { waitUntil: 'networkidle' });
        await settleAnimations(page);
        const axe = await new AxeBuilder({ page }).analyze();
        const bad = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
        expect(bad, `${u} axe`).toEqual([]);
      }
    });

    // QC r1 BUG-003: the error summary (empty form sent after the 3 s time trap) has links to the fields; they must
    // keep AA contrast on the pink box (#7F1B16 on #FCECEA), not take the Kit link colour. 2 rejected submissions,
    // no record (they count toward the 20 failed attempts / 10 min limit, not the 5 accepted).
    test('form error summary (booking + contact sent empty after 3 s): links #7F1B16 underlined, axe 0 serious/critical', { tag: '@form' }, async ({ page }, info) => {
      desktopOnly(info.project.name);
      for (const id of ['akd-booking-form', 'akd-contact-form']) {
        await page.goto(id === 'akd-booking-form' ? BOOK : '/contact/', { waitUntil: 'networkidle' });
        await passTimeTrap(page);
        await page.locator(`#${id} [type=submit]`).click();
        // The POST answers with a redirect (PRG): wait for the error page itself, not for the old page to go idle.
        const links = page.locator('.akd-status--err a');
        await expect(links.first(), `${id} summary links`).toBeVisible({ timeout: 15_000 });
        await page.waitForLoadState('networkidle');
        const styles = await links.evaluateAll((as) => [...new Set(as.map((a) => `${getComputedStyle(a).color} ${getComputedStyle(a).textDecorationLine}`))]);
        expect(styles, `${id} link colour`).toEqual(['rgb(127, 27, 22) underline']);
        await settleAnimations(page);
        const axe = await new AxeBuilder({ page }).analyze();
        const bad = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
        expect(bad, `${id} error state axe`).toEqual([]);
      }
    });
  });

  test('touch targets ≥ 44 px (buttons, fields, menu, footer links; inline links in sentences excepted)', async ({ page }) => {
    for (const u of ['/', '/contact/', '/pricing/', '/services/dental-implants/', '/what-to-expect-on-implant-day/']) {
      await page.goto(u, { waitUntil: 'networkidle' });
      const small = await page.evaluate(() => {
        const out: string[] = [];
        document.querySelectorAll('a[href], button, input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea, summary, [role=tab]').forEach((el) => {
          if (el.closest('.akd-hp') || !(el as HTMLElement).checkVisibility?.({ visibilityProperty: true } as any)) return;
          const cs = getComputedStyle(el);
          if (el.tagName === 'A' && cs.display === 'inline' && el.closest('p, li, label')) return; // inline link in a sentence (WCAG 2.5.8 exception)
          const b = el.getBoundingClientRect();
          if (b.width < 43.5 || b.height < 43.5) out.push(`${el.tagName} "${(el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 30)}" ${b.width.toFixed(2)}x${b.height.toFixed(2)}`); // 0.5 px for sub-pixel layout
        });
        return out;
      });
      expect(small, u).toEqual([]);
    }
  });

  test('header: Menu button below 1024 px only, main nav + Book now from 1024 px', async ({ page }) => {
    await page.goto('/');
    const wide = page.viewportSize()!.width >= 1024;
    await expect(page.locator('details.akd-mnav')).toBeVisible({ visible: !wide });
    await expect(page.locator('.akd-header__cta')).toBeVisible({ visible: wide });
    await expect(page.locator('nav.akd-nav')).toBeVisible({ visible: wide });
  });

  test('keyboard: visible focus ring; FAQ accordion and pricing tabs work with Tab/Enter/arrows', async ({ page }) => {
    test.skip(page.context().browser()?.browserType().name() === 'webkit', 'WebKit does not move focus to links with Tab by default (macOS setting)');
    await page.goto('/');
    await page.keyboard.press('Tab');
    const skip = page.locator('a.akd-skip');
    await expect(skip).toBeFocused();
    expect(await skip.evaluate((el) => getComputedStyle(el).outlineStyle)).not.toBe('none');

    const second = page.locator('.e-n-accordion-item').nth(1);
    const summary = second.locator('summary');
    await summary.focus();
    expect(await summary.evaluate((el) => getComputedStyle(el).outlineStyle)).not.toBe('none');
    await expect(second).not.toHaveAttribute('open', '');
    await page.keyboard.press('Enter');
    await expect(second).toHaveAttribute('open', '');
    await expect(summary).toHaveAttribute('aria-expanded', 'true');

    if (page.viewportSize()!.width >= 768) {
      await page.goto('/pricing/');
      const tabs = page.locator('.akd-tabs [role="tab"]:visible');
      await tabs.first().focus();
      await page.keyboard.press('ArrowRight');
      await page.keyboard.press('Enter');
      await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
      await expect(page.locator('.akd-tabs [role="tabpanel"]:visible')).toContainText('$350');
    }
  });
});

// ---------------------------------------------------------------------------------------------
// QC round 1 fixes (BUG-001, 002, 004, 005, 008, 009). No form submissions.
// ---------------------------------------------------------------------------------------------
test.describe('QC r1 fixes', () => {
  test('BUG-002 search: hero + crumbs, one H1, cards with date · author, search-again form, noindex; empty state', async ({ page }) => {
    await page.goto('/?s=cleaning', { waitUntil: 'networkidle' });
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('h1')).toContainText('cleaning');
    await expect(page.locator('.akd-search .akd-crumbs')).toBeVisible();
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    const cards = page.locator('.akd-search .akd-post-card');
    expect(await cards.count()).toBeGreaterThan(0);
    await expect(page.locator('.akd-search .akd-post-card.type-post .akd-post-meta time').first()).toBeVisible();
    const m = await page.evaluate(() => {
      const main = document.querySelector('main')!.getBoundingClientRect();
      const h1 = document.querySelector('h1')!.getBoundingClientRect();
      const header = document.querySelector('.akd-header')!.getBoundingClientRect();
      const img = document.querySelector('.akd-post-card__media img');
      const r = img ? img.getBoundingClientRect() : null;
      return { gapTop: h1.top - header.bottom, left: h1.left, ratio: r ? r.width / r.height : 1.5, main: main.width };
    });
    expect(m.gapTop, 'H1 not glued to the header').toBeGreaterThanOrEqual(24);
    expect(m.left, 'side gutter').toBeGreaterThanOrEqual(20);
    expect(Math.abs(m.ratio - 1.5), 'card image 3:2').toBeLessThan(0.05);
    await expect(page.locator('#akd-search-again')).toHaveValue('cleaning');

    await page.goto('/?s=zzzzqqq', { waitUntil: 'networkidle' });
    await expect(page.locator('h1')).toContainText('No results');
    await expect(page.locator('#akd-search-again')).toBeVisible();
    await expect(page.locator('.akd-search-empty a')).not.toHaveCount(0);
  });

  test('BUG-001 footer: "Visit us" hours never reach the "Explore" column (≥ 16 px apart)', async ({ page }) => {
    for (const width of [768, 1024, 1100, 1150, 1280, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto('/contact/', { waitUntil: 'networkidle' });
      const gap = await page.evaluate(() => {
        const hours = document.querySelector('.akd-footer .akd-hours')!.getBoundingClientRect();
        const links = [...document.querySelectorAll('#akd-menu-explore a')].map((a) => a.getBoundingClientRect());
        const sameBand = links.filter((l) => l.bottom > hours.top && l.top < hours.bottom && l.left >= hours.left);
        return sameBand.length ? Math.min(...sameBand.map((l) => l.left)) - hours.right : 999;
      });
      expect(gap, `${width}px`).toBeGreaterThanOrEqual(16);
    }
  });

  // R5 (bug 2): from 480 px one row with a 12 px gap; below 480 px stacked (button under the field, full width).
  test('RV-1 footer newsletter: email field ≥ 200 px, both 52 px high, gap 12 px, stacked < 480 (360–1920)', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const width of [360, 375, 400, 479, 480, 768, 900, 1024, 1100, 1199, 1200, 1280, 1440, 1920]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto('/contact/', { waitUntil: 'domcontentloaded' });
      const m = await page.evaluate(() => {
        const i = document.querySelector('.akd-footer #akd-nl-email')!.getBoundingClientRect();
        const b = document.querySelector('.akd-footer #akd-newsletter-form button[type="submit"]')!.getBoundingClientRect();
        return { iw: i.width, bw: b.width, ih: i.height, bh: b.height, dy: Math.abs(i.top - b.top), gy: b.top - i.bottom, bx: b.left - i.right, scrollW: document.documentElement.scrollWidth };
      });
      expect(m.iw, `${width}px field width`).toBeGreaterThanOrEqual(200);
      expect(Math.abs(m.ih - 52), `${width}px field height`).toBeLessThanOrEqual(0.5);
      expect(Math.abs(m.bh - 52), `${width}px button height`).toBeLessThanOrEqual(0.5);
      if (width < 480) {
        expect(Math.abs(m.gy - 12), `${width}px button 12 px under the field`).toBeLessThanOrEqual(0.5);
        expect(Math.abs(m.bw - m.iw), `${width}px button full width`).toBeLessThanOrEqual(0.5);
      } else {
        expect(m.dy, `${width}px same row`).toBeLessThanOrEqual(1);
        expect(Math.abs(m.bx - 12), `${width}px 12 px gap`).toBeLessThanOrEqual(0.5);
      }
      expect(m.scrollW, `${width}px no horizontal scroll`).toBeLessThanOrEqual(width);
    }
  });

  test('R5 bug 2: buttons share one system (52 px, radius 12, weight 600, 16 px, padding 28) and the footer Subscribe has ≥ 4.5:1 contrast', async ({ page }, info) => {
    desktopOnly(info.project.name);
    const sel = '.akd-header__cta, .akd-btn, .akd-el-btn .elementor-button, #akd-newsletter-form button[type="submit"], .akd-map__btn';
    for (const u of ['/', BOOK, '/contact/', '/news/', '/services/dental-implants/', NOT_FOUND]) {
      await page.goto(u, { waitUntil: 'domcontentloaded' });
      const r = await page.evaluate((s) => [...document.querySelectorAll(s)]
        .filter((el) => (el as HTMLElement).checkVisibility?.() && !el.closest('.akd-actionbar'))
        .map((el) => {
          const cs = getComputedStyle(el);
          return { t: (el.textContent || '').trim().slice(0, 24), h: Math.round(el.getBoundingClientRect().height), r: cs.borderTopLeftRadius, w: cs.fontWeight, f: cs.fontSize, px: cs.paddingLeft };
        }), sel);
      expect(r.length, u).toBeGreaterThan(0);
      for (const b of r) expect(b, `${u} ${b.t}`).toMatchObject({ h: 52, r: '12px', w: '600', f: '16px', px: '28px' });
    }
    await page.goto('/');
    const c = await page.locator('.akd-footer #akd-newsletter-form button[type="submit"]').evaluate((el) => {
      const lum = (rgb: string) => {
        const [r, g, b] = (rgb.match(/\d+(\.\d+)?/g) ?? []).slice(0, 3).map(Number).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; });
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
      };
      const cs = getComputedStyle(el);
      const a = lum(cs.color), b = lum(cs.backgroundColor);
      return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
    });
    expect(c).toBeGreaterThanOrEqual(4.5);
  });

  test('RV-2 Back to top: round 52 px (48 px < 768), never covers a footer link at the end of the page', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of ['/', '/contact/']) {
      for (const width of [360, 375, 400, 768, 1024, 1100, 1199, 1280, 1366, 1440, 1920]) {
        await page.setViewportSize({ width, height: 800 });
        await page.goto(u, { waitUntil: 'domcontentloaded' });
        await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
        const btn = page.locator('.akd-to-top');
        await expect(btn).toHaveClass(/is-visible/);
        await expect.poll(() => btn.evaluate((el) => getComputedStyle(el).opacity)).toBe('1');
        const m = await page.evaluate(() => {
          const top = document.querySelector('.akd-to-top')!;
          const r = top.getBoundingClientRect();
          const covered: string[] = [];
          document.querySelectorAll('.akd-footer__bottom a, .akd-footer a, .akd-footer input, .akd-footer button').forEach((a) => {
            const b = a.getBoundingClientRect();
            if (!b.width || b.top < 80 || b.bottom > innerHeight) return; // skip what sits under the sticky header / off screen
            for (const x of [b.left + 2, b.left + b.width / 2, b.right - 2]) {
              const hit = document.elementFromPoint(x, b.top + b.height / 2);
              if (hit && !a.contains(hit) && !hit.contains(a)) covered.push(`${(a.textContent || '').trim()} by ${hit.className}`);
            }
          });
          return { w: r.width, h: r.height, radius: getComputedStyle(top).borderRadius, covered };
        });
        const size = width < 768 ? 48 : 52;
        expect(m.w, `${u} ${width}px`).toBeCloseTo(size, 0);
        expect(m.h, `${u} ${width}px`).toBeCloseTo(size, 0);
        expect(m.radius, `${u} ${width}px round`).toBe('50%');
        expect(m.covered, `${u} ${width}px`).toEqual([]);
      }
    }
    // Keyboard focus is visible (outline), not only a colour change.
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => window.scrollTo(0, 1200));
    await expect(page.locator('.akd-to-top')).toHaveClass(/is-visible/);
    await page.locator('.akd-footer__menu a').last().focus();
    await page.keyboard.press('Tab');
    const focus = await page.evaluate(() => {
      const el = document.activeElement as HTMLElement;
      const cs = getComputedStyle(el);
      return { cls: el.className, outline: cs.outlineStyle, width: parseFloat(cs.outlineWidth) };
    });
    expect(focus.cls).toContain('akd-to-top');
    expect(focus.outline).toBe('solid');
    expect(focus.width).toBeGreaterThanOrEqual(2);
  });

  test('BUG-004 Elementor pages line up with the header/footer (1160 px content) from 1280 px', async ({ page }) => {
    for (const width of [1280, 1440, 1920]) {
      await page.setViewportSize({ width, height: 900 });
      for (const u of ['/', '/services/', '/pricing/', '/our-team/', '/about/', '/contact/', '/about-this-project/', '/privacy-policy/', '/news/']) {
        await page.goto(u, { waitUntil: 'domcontentloaded' });
        const d = await page.evaluate(() => document.querySelector('h1')!.getBoundingClientRect().left - document.querySelector('.akd-header .akd-brand')!.getBoundingClientRect().left);
        expect(Math.abs(d), `${u} at ${width}px`).toBeLessThanOrEqual(1);
      }
    }
  });

  test('BUG-005 pricing: centred 820 px column ≥ 768; accordion rows (title, its panel, next title) below 768', async ({ page }) => {
    await page.goto('/pricing/', { waitUntil: 'networkidle' });
    const vw = page.viewportSize()!.width;
    const wrap = await page.locator('.akd-pricing-wrap').boundingBox();
    if (vw >= 1024) {
      expect(wrap!.width).toBeLessThanOrEqual(821);
      expect(Math.abs(wrap!.x + wrap!.width / 2 - vw / 2), 'centred').toBeLessThanOrEqual(2);
    }
    if (vw < 768) {
      // R5 (bug 3): below 768 the titles are disclosure buttons (aria-expanded) and the panels role="region".
      const titles = page.locator('.akd-tabs .e-n-tab-title');
      const panel = page.locator('.akd-tabs [role="region"]:visible');
      const t1 = (await titles.nth(0).boundingBox())!;
      const t2 = (await titles.nth(1).boundingBox())!;
      const p = (await panel.boundingBox())!;
      expect(p.y, 'open panel below its title').toBeGreaterThan(t1.y);
      expect(t2.y, 'next title below the open panel').toBeGreaterThan(p.y + p.height - 1);
      await titles.nth(0).click(); // close the first so only the third is open
      await titles.nth(2).click();
      await expect(titles.nth(2)).toHaveAttribute('aria-expanded', 'true');
      const t3 = (await titles.nth(2).boundingBox())!;
      const p3 = (await page.locator('.akd-tabs [role="region"]:visible').boundingBox())!;
      expect(p3.y, 'third panel opens under the third title').toBeGreaterThan(t3.y);
      await expect(page.locator('.akd-tabs [role="region"]:visible')).toContainText('$4,800');
    }
  });

  test('BUG-008 <code> ≥ 16 px; BUG-009 prices of the first service row on one line (≥ 1024)', async ({ page }) => {
    await page.goto('/about-this-project/', { waitUntil: 'networkidle' });
    const sizes = await page.$$eval('main code', (els) => els.map((e) => parseFloat(getComputedStyle(e).fontSize)));
    expect(sizes.length).toBeGreaterThan(0);
    for (const s of sizes) expect(s).toBeGreaterThanOrEqual(16);
    if (page.viewportSize()!.width >= 1024) {
      await page.goto('/', { waitUntil: 'networkidle' });
      const tops = await page.$$eval('.akd-service-card .akd-price', (els) => els.slice(0, 3).map((e) => Math.round(e.getBoundingClientRect().top)));
      expect(new Set(tops).size, `price tops ${tops}`).toBe(1);
    }
  });
});

// ---------------------------------------------------------------------------------------------
// T17 WP Super Cache: pages come from the cache, and the forms still work on cached pages.
// These are the accepted submissions of the run (X-1, X-5, S2-AC2, S2-AC11, C-6): 1 booking, 1 contact, 1 newsletter
// (+ 1 repeated sign-up, not stored). Serial, desktop-1280 only.
// ---------------------------------------------------------------------------------------------
test.describe('T17 forms on cached pages', () => {
  test.describe.configure({ mode: 'serial' });

  test('T17 | public pages are served from the page cache for visitors', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of ['/', '/services/', '/pricing/', '/contact/', BOOK, '/services/dental-implants/', '/news/']) await gotoCached(page, u);
    // Query-string URLs (form results, ?service=) are never cached.
    const q = await page.request.get(BOOK + '?service=dental-implants');
    expect(q.headers()['x-wp-super-cache']).toBeUndefined();
  });

  test('T12/T17 | booking on cached /services/dental-implants/ → ref, record with service + price, admin email; cache kept', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Cachebook');
    const mailBefore = mailFiles();
    await gotoCached(page, '/pricing/'); // a second cached page, checked again after the submission
    await gotoCached(page, '/services/dental-implants/');
    await expect(page.locator('#akd-book-service')).toHaveValue('dental-implants');
    await fillBooking(page, { name: 'Riley Cachebook', email: 'riley.cachebook@example.com', phone: '(415) 555-0177', date: ymd(5) });
    await passTimeTrap(page);
    await page.click('#akd-booking-form button[type="submit"]');
    await expect(page).toHaveURL(/\/services\/dental-implants\/\?.*akd_status=sent.*akd_ref=AKD-\d+.*#akd-booking$/);
    const ref = new URL(page.url()).searchParams.get('akd_ref')!;
    await expect(page.locator('#akd-book-status[role="status"]')).toContainText('Thank you');
    await expect(page.locator('#akd-book-status[role="status"]')).toContainText(ref);
    await expectLiveResult(page);
    expect(inquiryCountFor('Cachebook')).toBe(before + 1);
    const id = wp(`post list --post_type=akd_inquiry --post_status=private --meta_key=akd_ref --meta_value=${ref} --field=ID`);
    expect(wp(`post meta get ${id} akd_service_key`)).toBe('dental-implants');
    expect(wp(`post meta get ${id} akd_est_price`)).toBe('3200');
    const subjects = await newMail(mailBefore);
    expect(subjects).toContain(`[An Khang Dental] Appointment request – Dental Implants – ${ref}`);
    // Saving the private inquiry did not wipe the page cache: Pricing is still the cached copy.
    const pricing = await page.request.get('/pricing/');
    expect(pricing.headers()['x-wp-super-cache'] ?? '').toContain('Served supercache');
  });

  test('T07/T17 | contact on cached /contact/ → Thank you, +1 contact record, admin email subject', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Cachecontact');
    const mailBefore = mailFiles();
    await gotoCached(page, '/contact/');
    await page.fill('#akd-contact-name', 'Casey Cachecontact');
    await page.fill('#akd-contact-email', 'casey.cachecontact@example.com');
    await page.selectOption('#akd-contact-topic', 'insurance');
    await page.fill('#akd-contact-message', 'Do you accept Delta Dental PPO for a routine cleaning visit?');
    await page.check('#akd-contact-consent');
    await passTimeTrap(page);
    await page.click('#akd-contact-form button[type="submit"]');
    await expect(page).toHaveURL(/akd_status=sent.*#akd-contact$/);
    await expect(page.locator('#akd-contact-status[role="status"]')).toContainText('Thank you');
    await expectLiveResult(page);
    expect(inquiryCountFor('Cachecontact')).toBe(before + 1);
    const subjects = await newMail(mailBefore);
    expect(subjects).toContain('[An Khang Dental] New contact message from Casey Cachecontact');
  });

  test("T07/T17 | newsletter in the footer of cached / → You're on the list; same email twice → one record, one email", { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const email = `akd-cache-${Date.now()}@example.com`;
    const mailBefore = mailFiles();
    for (let round = 1; round <= 2; round++) {
      await gotoCached(page, '/');
      await passTimeTrap(page);
      await page.fill('#akd-nl-email', email);
      await page.click('#akd-newsletter-form button[type="submit"]');
      await expect(page).toHaveURL(/akd_status=sent.*#akd-newsletter$/);
      await expect(page.locator('#akd-nl-status')).toContainText("You're on the list");
      await expectLiveResult(page);
      expect(inquiryCountByEmail(email)).toBe(1);
    }
    const subjects = await newMail(mailBefore);
    expect(subjects.filter((s) => s === '[An Khang Dental] New subscriber')).toHaveLength(1);
  });

  // QC-LK-005: a stamp printed in the HTML would be frozen in the cached copy. The forms print an empty field and
  // form-stamp.js fetches a stamp signed now from an uncached endpoint. The three tests above are the
  // "sent after 3 s → accepted" half; the tests below are the "sent at once → blocked" half and the no-JS path.
  test('T17/QC-LK-005 | cached pages print an empty stamp; the uncached endpoint signs one (no-store); JS fills it', async ({ page }, info) => {
    desktopOnly(info.project.name);
    for (const u of ['/', '/contact/', BOOK, '/services/dental-implants/']) {
      await page.request.get(u);
      const res = await page.request.get(u);
      expect(res.headers()['x-wp-super-cache'] ?? '').toContain('Served supercache');
      const html = await res.text();
      const stamps = html.match(/<input type="hidden" name="akd_ts" value="[^"]*">/g) ?? [];
      expect(stamps.length, `${u} has form stamp fields`).toBeGreaterThan(0);
      for (const s of stamps) expect(s, `${u}: stamp field must be empty in the cached HTML`).toBe('<input type="hidden" name="akd_ts" value="">');
    }
    const ep = await page.request.get('/wp-admin/admin-ajax.php?action=akd_core_stamp');
    expect(ep.status()).toBe(200);
    expect(ep.headers()['cache-control'] ?? '').toContain('no-store');
    expect(ep.headers()['x-wp-super-cache']).toBeUndefined();
    const ts = String((await ep.json()).ts);
    expect(ts).toMatch(/^\d{10}\.[0-9a-f]{32}$/);
    expect(Math.abs(Number(ts.split('.')[0]) - Date.now() / 1000)).toBeLessThan(30);
    await gotoCached(page, BOOK);
    await expect.poll(() => page.locator('#akd-booking-form input[name="akd_ts"]').inputValue()).toMatch(/^\d{10}\.[0-9a-f]{32}$/);
    await gotoCached(page, '/contact/');
    await expect.poll(() => page.locator('#akd-contact-form input[name="akd_ts"]').inputValue()).toMatch(/^\d{10}\.[0-9a-f]{32}$/);
  });

  // R5: a form sent at once is a bot signal – it gets the generic thank-you (silent block) and nothing is stored.
  test('T17/QC-LK-005 | booking, contact and newsletter sent at once on cached pages → silent fake thank-you, no record', { tag: '@form' }, async ({ page }, info) => {
    desktopOnly(info.project.name);
    const books = inquiryCountFor('Quickbook');
    const contacts = inquiryCountFor('Quickcontact');
    const email = `akd-quick-${Date.now()}@example.com`;

    await gotoCached(page, '/services/dental-implants/');
    await fillBooking(page, { name: 'Riley Quickbook', email: 'riley.quickbook@example.com', phone: '(415) 555-0178', date: ymd(5) });
    await page.click('#akd-booking-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-book-status');

    await gotoCached(page, '/contact/');
    await page.fill('#akd-contact-name', 'Casey Quickcontact');
    await page.fill('#akd-contact-email', 'casey.quickcontact@example.com');
    await page.fill('#akd-contact-message', 'Do you accept Delta Dental PPO for a routine cleaning visit?');
    await page.check('#akd-contact-consent');
    await page.click('#akd-contact-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-contact-status');

    await gotoCached(page, '/');
    await page.fill('#akd-nl-email', email);
    await page.click('#akd-newsletter-form button[type="submit"]');
    await expectSilentBlock(page, 'akd-nl-status');

    expect(inquiryCountFor('Quickbook')).toBe(books);
    expect(inquiryCountFor('Quickcontact')).toBe(contacts);
    expect(inquiryCountByEmail(email)).toBe(0);
  });

  test('T17/QC-LK-005 | JavaScript off: contact on cached /contact/ is still accepted and flagged akd_no_js', { tag: '@form' }, async ({ browser, baseURL }, info) => {
    desktopOnly(info.project.name);
    const before = inquiryCountFor('Nojscontact');
    const ctx = await browser.newContext({ baseURL, javaScriptEnabled: false });
    try {
      const page = await ctx.newPage();
      await gotoCached(page, '/contact/');
      expect(await page.locator('#akd-contact-form input[name="akd_ts"]').inputValue()).toBe('');
      await page.fill('#akd-contact-name', 'Morgan Nojscontact');
      await page.fill('#akd-contact-email', 'morgan.nojscontact@example.com');
      await page.fill('#akd-contact-message', 'Is there parking near the clinic for a morning visit?');
      await page.check('#akd-contact-consent');
      await page.click('#akd-contact-form button[type="submit"]');
      await expect(page).toHaveURL(/akd_status=sent.*#akd-contact$/);
      await expect(page.locator('#akd-contact-status[role="status"]')).toContainText('Thank you');
    } finally {
      await ctx.close();
    }
    expect(inquiryCountFor('Nojscontact')).toBe(before + 1);
    const ids = wp('post list --post_type=akd_inquiry --post_status=private --s=Nojscontact --orderby=ID --order=DESC --field=ID').split(/\s+/);
    expect(wp(`post meta get ${ids[0]} akd_no_js`)).toBe('1');
    // Submissions that came through JavaScript are not flagged.
    const js = wp('post list --post_type=akd_inquiry --post_status=private --s=Cachebook --orderby=ID --order=DESC --field=ID').split(/\s+/);
    expect(wp(`post meta list ${js[0]} --keys=akd_no_js --format=count`)).toBe('0');
  });
});

// ---------------------------------------------------------------------------------------------
// T18 site-wide checks: language (S2-AC3, S2-AC13, C-8), links + console (C-7), fonts, favicon (C-10),
// security basics (C-9), settings (X-6, S2-AC10)
// ---------------------------------------------------------------------------------------------
// Vietnamese letters (PLAN T18 list + ă ơ ư ĩ ũ), any case. Plain Latin accents used in English (é, à…) are not flagged.
const VI = /[ạảấầẩẫậắằẳẵặẹẻếềểễệịỉọỏốồổỗộớờởỡợụủứừửữựỳỵỷỹđăơưĩũ]/iu;
const viHits = (text: string) => {
  const out: string[] = [];
  const re = new RegExp(VI.source, 'giu');
  let m: RegExpExecArray | null;
  while ((m = re.exec(text)) && out.length < 5) out.push(text.slice(Math.max(0, m.index - 30), m.index + 30).replace(/\s+/g, ' '));
  return out;
};

test.describe('T18 language, links, console, favicon, settings', () => {
  test('no Vietnamese text on any public URL, 404, form states or wp-login (S2-AC3)', async ({ page }, info) => {
    desktopOnly(info.project.name);
    const states = [
      BOOK + '?akd_form=booking&akd_status=sent', '/contact/?akd_form=contact&akd_status=sent',
      '/?akd_form=newsletter&akd_status=sent', '/?s=implant', '/wp-login.php',
    ];
    for (const u of [...MAIN_URLS, NOT_FOUND, ...states]) {
      await page.goto(u);
      const html = await page.content();
      expect(viHits(html), `${u} Vietnamese characters`).toEqual([]);
      expect(html, `${u} Elementor placeholder image`).not.toContain('placeholder.png');
      expect(html.toLowerCase(), `${u} lorem ipsum`).not.toContain('lorem ipsum');
    }
  });

  test('no Vietnamese text in emails, form messages, theme/plugin/seed files; site language en_US (S2-AC3, S2-AC13, C-8)', async () => {
    // Every captured email (runtime/mail/an-khang-dental/*.eml): subject and body.
    const mails = mailFiles();
    for (const f of mails) {
      const { subject, body } = readMail(f);
      expect(viHits(`${subject}\n${body}`), `email ${f}`).toEqual([]);
    }
    // Every string the site can print comes from these files (form errors and thank-you messages included).
    const roots = ['wp-content/themes/akd-child', 'wp-content/plugins/akd-core', 'seed'].map((d) => path.join(SITE_ROOT, d));
    const walk = (dir: string): string[] => fs.readdirSync(dir, { withFileTypes: true }).flatMap((e) =>
      e.isDirectory() ? walk(path.join(dir, e.name)) : /\.(php|js|css|md|json|svg)$/.test(e.name) ? [path.join(dir, e.name)] : []);
    for (const file of roots.flatMap(walk)) {
      const text = fs.readFileSync(file, 'utf8');
      expect(viHits(text), path.relative(SITE_ROOT, file)).toEqual([]);
      expect(text.toLowerCase(), path.relative(SITE_ROOT, file)).not.toContain('lorem ipsum');
    }
    // Default labels of WordPress, Elementor, Hello and Two Factor stay English: no locale set, no language packs.
    expect(['[]', '[{"option_name":"WPLANG","option_value":""}]', '[{"option_name":"WPLANG","option_value":"en_US"}]']).toContain(wp('option list --search=WPLANG --format=json'));
    const langDir = path.join(ROOT, 'runtime', 'an-khang-dental', 'wp-content', 'languages');
    const packs = fs.existsSync(langDir) ? fs.readdirSync(langDir, { recursive: true }).map(String).filter((f) => /\.(mo|l10n\.php)$/.test(f)) : [];
    expect(packs).toEqual([]);
    // No multilingual plugin (one language only).
    const plugins = wp('plugin list --skip-update-check --field=name');
    for (const p of ['polylang', 'sitepress-multilingual-cms', 'translatepress-multilingual', 'header-footer-elementor']) expect(plugins.split('\n')).not.toContain(p);
  });

  test('internal links: 0 broken (C-7)', async ({ page, request, baseURL }, info) => {
    desktopOnly(info.project.name);
    test.setTimeout(180_000);
    const origin = new URL(baseURL!).origin;
    const skip = /(wp-admin|wp-login|logout|xmlrpc|wp-json|mailto:|tel:)/i;
    const links = new Set<string>();
    for (const u of [...MAIN_URLS, NOT_FOUND]) {
      await page.goto(u, { waitUntil: 'domcontentloaded' });
      const hrefs = await page.$$eval('a[href], link[rel~="icon"], link[rel="apple-touch-icon"], img[src]', (els) =>
        els.map((e) => (e as HTMLAnchorElement).href || (e as HTMLImageElement).src));
      for (const h of hrefs) if (h && h.startsWith(origin) && !skip.test(h)) links.add(h.split('#')[0]);
      links.delete(new URL(NOT_FOUND, origin).href); // the 404 page links to itself (skip link #main)
    }
    expect(links.size).toBeGreaterThan(30);
    const broken: string[] = [];
    for (const link of links) {
      const r = await request.get(link, { maxRedirects: 5 }).catch(() => null);
      if (!r || r.status() >= 400) broken.push(`${r?.status() ?? 'ERR'} ${link}`);
    }
    expect(broken, `checked ${links.size} links`).toEqual([]);
  });

  test('0 console errors, 0 failed requests, no Google Fonts / Google Maps request on every URL (C-7)', async ({ page }) => {
    test.setTimeout(180_000);
    const errors: string[] = [];
    const third: string[] = [];
    let current = '';
    page.on('console', (m) => {
      if (m.type() !== 'error') return;
      // The 404 page itself answers 404 on purpose; the browser logs that document status as an error.
      if (current === NOT_FOUND && /status of 404/.test(m.text())) return;
      errors.push(`${current}: ${m.text()}`);
    });
    page.on('pageerror', (e) => errors.push(`${current}: ${e.message}`));
    page.on('requestfailed', (r) => {
      const why = r.failure()?.errorText ?? '';
      // Requests cancelled by the next navigation (lazy images below the fold) are not errors.
      if (/ERR_ABORTED|NS_BINDING_ABORTED|cancelled/i.test(why)) return;
      errors.push(`${current}: failed ${r.url()} ${why}`);
    });
    page.on('request', (r) => {
      if (/fonts\.(googleapis|gstatic)\.com|google\.[a-z.]+\/maps/.test(r.url())) third.push(`${current}: ${r.url()}`);
    });
    for (const u of [...MAIN_URLS, NOT_FOUND]) {
      current = u;
      await page.goto(u, { waitUntil: 'networkidle' });
      await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight)); // trigger lazy images / reveal
      await page.waitForTimeout(300);
    }
    expect(errors).toEqual([]);
    expect(third).toEqual([]);
  });

  test('favicon: SVG icon + Site Icon PNGs in <head>, /favicon.ico → 32 px PNG (C-10)', async ({ page, request }) => {
    await page.goto('/');
    await expect(page.locator('link[rel="icon"][type="image/svg+xml"]')).toHaveCount(1);
    await expect(page.locator('link[rel="icon"][sizes="32x32"]')).toHaveCount(1);
    await expect(page.locator('link[rel="apple-touch-icon"]')).toHaveCount(1);
    for (const href of await page.locator('link[rel="icon"], link[rel="apple-touch-icon"]').evaluateAll((ls) => ls.map((l) => (l as HTMLLinkElement).href))) {
      const r = await request.get(href);
      expect(r.status(), href).toBe(200);
      expect(r.headers()['content-type'], href).toMatch(/^image\//);
    }
    const ico = await request.get('/favicon.ico', { maxRedirects: 0 });
    expect(ico.status()).toBe(302);
    expect(ico.headers()['location']).toMatch(/-32x32\.png$/);
    const png = await request.get('/favicon.ico');
    expect(png.status()).toBe(200);
    expect(png.headers()['content-type']).toBe('image/png');
    expect((await request.get('/privacy-policy/')).status()).toBe(200);
  });

  test('settings: comments closed, security basics, plugins, Elementor experiments (X-6, C-9, S2-AC10)', async ({ request }, info) => {
    desktopOnly(info.project.name);
    expect(wp('option get default_comment_status')).toBe('closed');
    expect(wp('option get default_ping_status')).toBe('closed');
    expect(wp('config get DISALLOW_FILE_EDIT')).toBe('1');
    const logins = wp('user list --field=user_login').split('\n');
    expect(logins).not.toContain('admin');
    // Display names differ from logins (the /author/ URL would not reveal the admin login anyway: 404).
    const users = JSON.parse(wp('user list --fields=user_login,display_name --format=json')) as Array<{ user_login: string; display_name: string }>;
    for (const u of users) expect(u.display_name).not.toBe(u.user_login);
    const active = wp('plugin list --status=active --skip-update-check --field=name').split('\n');
    for (const p of ['akd-core', 'elementor', 'two-factor', 'limit-login-attempts-reloaded', 'updraftplus', 'wp-super-cache', 'sqlite-database-integration']) {
      expect(active, p).toContain(p);
    }
    expect(wp('theme list --status=active --skip-update-check --field=name')).toBe('akd-child');
    for (const e of ['container', 'e_font_icon_svg', 'e_optimized_markup', 'additional_custom_breakpoints']) {
      expect(wp(`option get elementor_experiment-${e}`), e).toBe('active');
    }
    expect(wp('option get elementor_google_font')).toBe('0');
    // A post page has no comment form.
    const post = await (await request.get('/what-to-expect-on-implant-day/')).text();
    expect(post).not.toMatch(/leave a (comment|reply)|id="respond"|comment-form/i);
  });
});

// ---------------------------------------------------------------------------------------------
// S2-AC1: change the Primary Global Color → the whole site follows; then back to the approved colour.
// Runs only in the "kit-color" project (playwright.akd.config.ts), after all other tests.
// ---------------------------------------------------------------------------------------------
const KIT_DESIGN = JSON.parse(fs.readFileSync(path.join(SITE_ROOT, 'design', 'elementor-kit.json'), 'utf8'));
const APPROVED_PRIMARY: string = KIT_DESIGN.kit.system_colors.find((c: { _id: string }) => c._id === 'primary').color.toUpperCase();
const TEST_PRIMARY = '#8A2BE2';
const rgb = (hex: string) => `rgb(${parseInt(hex.slice(1, 3), 16)}, ${parseInt(hex.slice(3, 5), 16)}, ${parseInt(hex.slice(5, 7), 16)})`;
const setPrimary = (hex: string) => wp(`eval-file sites/an-khang-dental/seed/tools/set-kit-color.php set ${hex.replace('#', '')}`);
/** WP Super Cache answers with Cache-Control: max-age=3, so the browser may reuse a page loaded < 3 s ago. */
const pastBrowserCache = (page: Page) => page.waitForTimeout(3500);

/** Count elements whose colour, background, border, fill or stroke equals `target` (computed rgb). */
const countColour = (page: Page, target: string) =>
  page.evaluate((t) => {
    let n = 0;
    for (const el of document.querySelectorAll('body *')) {
      const cs = getComputedStyle(el);
      if ([cs.color, cs.backgroundColor, cs.borderTopColor, cs.borderLeftColor, cs.borderBottomColor, cs.fill, cs.stroke].includes(t)) n++;
    }
    return n;
  }, target);

test.describe('S2-AC1 Global Colors', () => {
  test('setup: site answers and the Kit Primary is the approved colour', { tag: '@setup' }, async ({ request }, info) => {
    test.skip(info.project.name !== 'akd-setup', 'runs only in the akd-setup project of playwright.akd.config.ts');
    expect((await request.get('/')).status()).toBe(200);
    expect(wp('eval-file sites/an-khang-dental/seed/tools/set-kit-color.php get')).toContain(`primary=${APPROVED_PRIMARY}`);
  });

  test('changing Primary in the Kit recolours buttons, links, icons and borders on every page; then it is set back', { tag: '@kit-color' }, async ({ page }, info) => {
    test.skip(info.project.name !== 'kit-color', 'runs only in the kit-color project (teardown) of playwright.akd.config.ts, after all other tests');
    test.setTimeout(180_000);
    const pages = ['/', '/services/', '/pricing/', '/services/dental-implants/', '/our-team/', '/contact/', '/news/'];
    const heroCta = () => page.locator('.akd-hero').getByRole('link', { name: 'Book an appointment' });

    expect(setPrimary(APPROVED_PRIMARY)).toContain(`primary=${APPROVED_PRIMARY}`);
    await page.goto('/');
    const before = await heroCta().evaluate((el) => getComputedStyle(el).backgroundColor);
    expect(before).toBe(rgb(APPROVED_PRIMARY));

    try {
      expect(setPrimary(TEST_PRIMARY)).toContain(`primary=${TEST_PRIMARY}`);
      await pastBrowserCache(page);
      for (const u of pages) {
        await page.goto(u, { waitUntil: 'networkidle' });
        const v = await page.evaluate(() => getComputedStyle(document.body).getPropertyValue('--e-global-color-primary').trim().toUpperCase());
        expect(v, u).toBe(TEST_PRIMARY);
        // Header "Book now" button and the brand mark follow on every page.
        expect(await page.locator('.akd-header__cta').evaluate((el) => getComputedStyle(el).backgroundColor), u).toBe(rgb(TEST_PRIMARY));
        expect(await page.locator('.akd-header .akd-brand__mark rect').evaluate((el) => getComputedStyle(el).fill), u).toBe(rgb(TEST_PRIMARY));
        // At least 4 elements use the new colour and none keeps the old one.
        expect(await countColour(page, rgb(TEST_PRIMARY)), `${u} elements in the new colour`).toBeGreaterThanOrEqual(4);
        expect(await countColour(page, rgb(APPROVED_PRIMARY)), `${u} elements still in the old colour`).toBe(0);
      }
      await page.goto('/');
      expect(await heroCta().evaluate((el) => getComputedStyle(el).backgroundColor)).toBe(rgb(TEST_PRIMARY));
      // Elementor's own Button widget (Kit theme style "button background = Primary").
      await page.goto('/our-team/');
      expect(await page.locator('a.elementor-button').first().evaluate((el) => getComputedStyle(el).backgroundColor)).toBe(rgb(TEST_PRIMARY));
    } finally {
      expect(setPrimary(APPROVED_PRIMARY)).toContain(`primary=${APPROVED_PRIMARY}`);
    }
    await pastBrowserCache(page);
    await page.goto('/');
    expect(await heroCta().evaluate((el) => getComputedStyle(el).backgroundColor)).toBe(rgb(APPROVED_PRIMARY));
    expect(await page.evaluate(() => getComputedStyle(document.body).getPropertyValue('--e-global-color-primary').trim().toUpperCase())).toBe(APPROVED_PRIMARY);
  });
});
