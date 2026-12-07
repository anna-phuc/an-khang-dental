# An Khang Dental

A family dental clinic website for a fictional clinic in San Jose, CA, built on WordPress with Elementor (free),
the Hello Elementor theme, a child theme (`akd-child`) and a small data plugin (`akd-core`).
English only, prices in USD. Portfolio demo website – not a real clinic.

- Local URL: http://localhost:8882
- Static preview (Vercel, forms are a demo there: they validate and confirm but send and store nothing): https://an-khang-dental.vercel.app/
- Stack: WordPress 7.x, PHP 8.2 (the binary bundled with the LocalWP app), SQLite (Database Integration plugin),
  Hello Elementor (parent theme) + Elementor (free), Two Factor, Limit Login Attempts Reloaded, UpdraftPlus,
  WP Super Cache. No Docker, no MySQL, no Git in the build, no paid plugins, no SEO or form plugin.
- Prefix `akd_` (plugin functions `akd_core_*`, theme functions `akd_child_*`), text domain `akd`.
- Comments are switched off site-wide. All public content is signed by fictional authors, never the admin.

## What the site does

- 10 pages (Home, Services, Pricing, Our Team, About, News, Contact, Book an appointment, About this project,
  Privacy Policy), 3 service pages sharing one template (Braces & Aligners, Dental Implants, Teeth Whitening),
  3 News posts, a custom 404.
- Booking form on its own page `/book-appointment/` (`?service=<key>` preselects the service; old
  `/contact/#book` links are forwarded) and on every service page: US phone check, preferred date (tomorrow to
  6 months, closed on Sundays), service dropdown with a "Starting from $X" estimate, reference number
  `AKD-<year><id>`. Contact form on `/contact/` and a newsletter form (footer and News page).
- Every submission is stored as a private **Inquiry** (Inquiries menu in the admin, administrators only) and the
  clinic is told by email (`admin_email`). No confirmation email goes to the visitor.
- Spam protection without third-party services: nonce, honeypot, 3-second time trap, rate limit (5 accepted
  submissions per 10 minutes per hashed IP; raw IPs are never stored), Post/Redirect/Get. The time trap uses an
  HMAC-signed timestamp (valid 2 hours). A timestamp printed in the HTML would be frozen in the page cache, so the
  forms print an empty field and `akd-core/assets/js/form-stamp.js` (2 KB, deferred) fetches one signed now from
  `admin-ajax.php?action=akd_core_stamp` (`Cache-Control: no-store`, `DONOTCACHEPAGE`, stores nothing) after the
  page loads; a form sent before that waits for it, and the server rejects anything sent less than 3 seconds
  after the stamp. Without JavaScript the field stays empty: the form is still accepted (honeypot and rate limit
  apply) and the inquiry shows "Sent without JavaScript" (meta `akd_no_js`), so real visitors are never blocked.
  Content checks: no links in one-line fields, at most 2 links in a message (none without JavaScript), no
  control/zero-width/garbled characters, no line breaks in header fields (email header injection), length limits.
  A blocked bot (honeypot, too fast, forged stamp, header injection, links, odd characters) sees the normal
  thank-you message; nothing is stored or emailed, and the block is listed under Inquiries → Blocked submissions
  (last 100: time, form, reason, a short hash of the network – no IP, nothing the visitor typed).
- SEO without a plugin: title (core), one meta description per page, canonical, Open Graph, JSON-LD `Dentist`
  (Home, Contact), `BreadcrumbList` + `FAQPage` (service pages), core sitemap without users/inquiries/attachments.
- Elementor: Global Colors and Global Fonts in the Kit, Containers only (no Section/Column), 5 saved templates
  (AKD Hero, AKD Service Card, AKD Book CTA, AKD Doctor Card, AKD FAQ), tablet/mobile settings.
- Mobile action bar (Call, WhatsApp, Book) below 768 px; map loads only after "Load map"; motion (hover, reveal
  on scroll, Back to top, parallax) is switched off for `prefers-reduced-motion`.
- Favicon: the WordPress Site Icon (`seed/content/site-icon.php`, 512 px PNG → 32/180/192/270 px, `/favicon.ico`
  redirects to the 32 px file) plus an SVG icon from the child theme (`assets/icons/favicon.svg`). Until a Site Icon
  is set, the theme's own PNGs are used instead of the WordPress logo.

## Screenshots

First screen, local site, reduced motion (`docs/screenshots/`):

| Desktop 1280 | Mobile 375 |
| --- | --- |
| ![Home, desktop](docs/screenshots/home-1280.jpg) | ![Home, mobile](docs/screenshots/home-375.jpg) |
| ![Dental Implants, desktop](docs/screenshots/service-dental-implants-1280.jpg) | ![Dental Implants, mobile](docs/screenshots/service-dental-implants-375.jpg) |
| ![Pricing, desktop](docs/screenshots/pricing-1280.jpg) | ![Pricing, mobile](docs/screenshots/pricing-375.jpg) |
| ![Contact and booking, desktop](docs/screenshots/contact-1280.jpg) | ![Contact and booking, mobile](docs/screenshots/contact-375.jpg) |

## Custom code (what is hand-written)

| Where | What |
| --- | --- |
| `wp-content/plugins/akd-core/` | Service CPT `akd_service` = the catalog (6 services; starting price and other prices as service meta), service meta + meta box (incl. per-service FAQ), settings page "An Khang Dental settings" (`includes/settings.php`, option `akd_site_settings`), data shortcodes (`includes/data-shortcodes.php`), Inquiry CPT `akd_inquiry` (no REST, not public, `create_posts` = `do_not_allow`) + admin columns/filter/read-only meta box, the three forms (`includes/form-*.php`, `templates/*.php`), clinic details in one place (`includes/business-info.php`), SEO + JSON-LD (`includes/seo.php`) and the SEO box (`includes/seo-fields.php`), 12 Elementor widgets (`includes/elementor.php`, `includes/elementor/class-akd-core-widget-*.php`), 3 blocks (`blocks/post-cta`, `blocks/faq`, `blocks/faq-item`, `includes/blocks.php`; plain JS, no build), comment and author-archive hardening, WP Super Cache add-on for the static export, `languages/akd.pot` |
| `wp-content/themes/akd-child/` | Header, footer, mobile action bar, 404, News and single post templates, `single-akd_service.php`, shortcodes `[akd_hours]` `[akd_clinic_info]` `[akd_map]`, `main.css` (tokens bridged to the Elementor Global Colors), motion/map/accordion scripts (no library), asset trimming for performance, favicon, custom-logo support and editor styles, `languages/akd.pot` |
| `seed/` | Everything that is not code: settings (`setup.sh`), Elementor Kit, templates and pages built in PHP, posts from Markdown, menus, images, site icon (`seed.sh`) |

## Editing content in wp-admin

Every business fact has one home; pages only print it (QC-BACKEND BE-AKD-01…03, Minor/Nit round).

| What | Where to edit | Shown in |
| --- | --- | --- |
| Logo | **Appearance → Customize → Site Identity → Logo** (empty = the tooth mark + the site title as wordmark, last word in teal) | Header (loaded at once), footer (lazy) |
| Site title (wordmark and "…, home" label) | Settings → General → Site Title | Header, footer, page titles |
| Clinic name, address, phone, WhatsApp, email for form notifications, map pin, price range | **Settings → An Khang Dental settings** → Clinic details | Top bar, footer, mobile action bar, Contact page, booking form, JSON-LD, the Elementor "Business field" widgets, every `[akd_phone]` / `[akd_address]` |
| Opening hours (per day; empty = closed) | Settings → An Khang Dental settings → Opening hours | Top bar, footer, `[akd_hours]`, About page, booking form hint and date check (closed days are refused), JSON-LD |
| Header "Book now" button (text + link), footer introduction and column titles | Settings → An Khang Dental settings → Header and footer | Every page |
| Service page help box and price note, News newsletter title, default text of the article call-to-action | Settings → An Khang Dental settings → Service pages, News and articles | Service pages, /news/, articles |
| Form wording: contact form title, introduction, **topics** (one "key \| Label" per line, max 12, checked on save), thank-you messages, reply-time promise; booking form title, introduction, thank-you (`{reference}`), "what happens next" (`{phone}`); newsletter thank-you | Settings → An Khang Dental settings → **Forms** | Contact page, booking forms, newsletter forms |
| Services: name, order, starting price, other prices, own page or not, card icon/link text, duration, price note, FAQ, meta description | **Services → edit** (box "Service details"; "Order" in Page Attributes) | Booking form list and estimate, Business field / Price table widgets, every `[akd_price]`, service pages, related cards |
| SEO title (≤ 70 characters) and meta description of a page or article; SEO title of a service | Edit screen → box **SEO** (character counter). Elementor pages: Pages → Edit (block editor screen), the box is under the content. Empty = automatic (page title – site name; excerpt or start of the text) | `<title>`, `og:title`, `<meta name="description">` |
| News page heading and introduction | **Pages → News** (block editor: an H1 heading with the anchor `akd-news-title` + a paragraph with the class `akd-lead`) | /news/ |
| Page content | Pages → Edit with Elementor (widgets below); articles in Posts (block editor, blocks below) | – |
| Menus | Appearance → Menus | Header, footer |

Saving the settings page or a service purges the page cache automatically. The demo notice at the bottom of the footer is fixed on purpose (portfolio requirement).

### Elementor widgets (category "An Khang Dental" in the widget panel)

No page uses an HTML widget any more: every former HTML block is a widget with fields, and text is typed directly on the canvas (click and type) except where noted.

| Widget | Use | Editing |
| --- | --- | --- |
| Business field | Clinic data and prices: phone (call link), address, clinic name, open days/times, email, WhatsApp, starting price of a service, a line of "Other prices"; optional prefix ("From", "Prefer to talk?"), badge, icon, look (heading / contact line / plain) | Panel only (the value is read from Settings/Services, so it is never typed); the editor preview shows the real value |
| Breadcrumb | Home › parent page › current page, automatic | Panel: home label |
| Trust row | Hero ticks (icon + text, repeater) | Canvas text; add/remove/reorder items in the panel |
| Card icon | Icon tile of a card (light/dark) | Panel |
| Card links | Links under a service card (repeater; "Call clinic" type uses the Settings phone, `{phone}` in the text) | Canvas text; link in the panel |
| Price table | Rows of service/item prices read from Services (repeater), caption, "From" label | Canvas labels; prices follow Services |
| Review card | Stars, review, name, treatment | Canvas |
| Doctor photo | Image from the Media Library (theme illustration until one is chosen), alt text | Panel (Media Library) |
| Doctor details | Specialty chips, facts (dt/dd), lines with icons (three repeaters) | Canvas text; items in the panel |
| Check list, Steps, Arrow link | Ticked list, numbered steps, "more" link | Canvas text; items in the panel |

The Elementor Saved Templates (Templates → Saved Templates, category **An Khang Dental**: AKD Hero, AKD Service Card, AKD Book CTA, AKD Doctor Card, AKD FAQ) use these widgets; insert one with the folder icon in the editor → My Templates. A template inserted into a page is a copy: later changes to the template do not change pages already using it.

### Block editor blocks (articles; category "An Khang Dental" in the inserter)

| Block | Use | Editing |
| --- | --- | --- |
| Booking call-to-action | Box at the end of an article (every seeded article ends with one). When it is the last block it prints in the article footer, above the author box | Heading, text and button text typed on the canvas; link from the toolbar link button. Untouched text follows Settings → "Articles: call-to-action…"; "Use the site-wide text" in the sidebar puts it back. Empty text = hidden. An article without the block shows the Settings box |
| FAQ + FAQ question | Questions and answers that open on click (same look as service pages) | Heading, questions and answers typed on the canvas; add a question with "+", remove/duplicate/move with the block toolbar; "Open when the page loads" in the sidebar |

The theme stylesheet is loaded in the block editor, so the blocks look as on the site.

**Service prices inside article text.** In a paragraph, heading or list item, click where the price goes and use the toolbar button **Insert service price** (dollar icon): pick a service's starting price or one of its "Other prices". The editor shows the price itself on a light background (tooltip "Updates automatically from the service price"; click it to open the service); it is removed like one character with Backspace/Delete. The site always prints the current price from Services → the service, so changing a price there updates every article. Stored as `<span class="akd-token" data-akd-service="check-up-cleaning">$95</span>` (or `data-akd-item="clear-aligners"`); the seed (`seed/content/price-tokens.php`) turns old `[akd_price …]` shortcodes in block-editor posts and pages into these tokens. A price whose service or line no longer exists prints nothing, like the shortcode.

### Shortcodes

Still available for any text (block editor Shortcode block, inline in a paragraph, Elementor Text Editor/Shortcode widgets; the full list is also at the bottom of the settings page):

| Shortcode | Prints |
| --- | --- |
| `[akd_phone]` | Phone as a call link; `link="no"` plain text, `text="Call {phone}"`, `format="tel"` only the `tel:` address (for an `href` you write yourself) |
| `[akd_address]` | Address; `part="street"` or `part="city"` |
| `[akd_clinic_name]` | Clinic name |
| `[akd_hours]`, `[akd_open_days]`, `[akd_open_time day="monday"]`, `[akd_close_time day="saturday"]` | Hours table, "Monday to Saturday", "8:00 AM", "2:00 PM" |
| `[akd_price service="teeth-whitening"]` | Starting price of a service ("$350") |
| `[akd_price item="clear-aligners"]` | A line of a service's "Other prices" ("$5,500"); the key is the name in lowercase with dashes |
| `[akd_clinic_info]`, `[akd_map]`, `[akd_booking_form service="…"]`, `[akd_contact_form]`, `[akd_newsletter_form]` | Address list, click-to-load map, forms |

Prices on Home, Services and Pricing come from the Business field and Price table widgets; meta descriptions and service texts use `[akd_price]` (stored up to 300 characters, printed cut to 155 after replacement), so a price is changed in one place. Inside the Elementor editor, shortcodes typed in a **Heading** widget still show as written (Elementor previews Heading text in the browser); use the Business field widget for data instead.

### Translations (interface text)

Labels of form fields, error messages, breadcrumbs, 404/search text and other interface strings are translatable strings (text domain `akd`), not settings. Templates: `wp-content/plugins/akd-core/languages/akd.pot` and `wp-content/themes/akd-child/languages/akd.pot` (regenerate with `bash scripts/wp.sh an-khang-dental i18n make-pot <source folder> <folder>/languages/akd.pot --domain=akd`). To translate or reword: open the .pot in Poedit (free), save `akd-<locale>.po` / `.mo` (for example `akd-en_US.mo` to reword English), and put the plugin file in `wp-content/languages/plugins/` and the theme file in `wp-content/languages/themes/` (both `akd-<locale>.mo`; files there survive updates). Block editor strings use the JSON files Poedit/WP-CLI make (`wp i18n make-json`).

## Layout

```
sites/an-khang-dental/
  wp-content/themes/akd-child/     child theme of Hello Elementor
  wp-content/plugins/akd-core/     data plugin (see "Custom code")
  seed/setup.sh                    configuration: themes, plugins, locale, timezone, permalinks, site identity,
                                   discussion settings, Elementor options and experiments, WP Super Cache settings
  seed/seed.sh                     content steps (Elementor Kit, templates, pages – built by PHP, not by hand)
  seed/elementor/lib.php           helpers that build Elementor Container/widget data with stable IDs
  seed/elementor/kit.php           Global Colors and Global Fonts of the Elementor Kit (from design/elementor-kit.json)
  seed/elementor/components.php    reusable sections and the 5 template builders
  seed/elementor/templates.php     saves the 5 templates to Templates > Saved Templates and exports them as JSON
  seed/elementor/templates/*.json  importable Elementor template files (Templates > Import)
  seed/elementor/pages/*.php       one script per page
  seed/content/                    fictional authors, settings defaults, service catalog, News page + 3 posts (Markdown in posts/), menus, site icon
  seed/images/                     images imported into the Media Library by the seed
  seed/plugins-config.php          WP Super Cache settings (they live in wp-content/wp-cache-config.php)
  seed/tools/                      read-only checks (Elementor data audit, authors, forms, core) and helpers:
                                   clear-page-cache.php (purge the page cache), set-kit-color.php (test of S2-AC1)
  composer.json, phpcs.xml.dist    PHP_CodeSniffer + WordPress Coding Standards (development only)
  design/                          approved design: tokens, Elementor kit JSON, wireframes, images, icons
  handoff/                         plan, design notes, build log, QA and review reports, release notes
runtime/an-khang-dental/           the WordPress install (not hand-edited; theme/plugin are symlinked into it)
qa/tests/an-khang-dental.spec.ts   Playwright tests for this site
```

## Install from scratch

All commands run from the project root (the folder that contains `scripts/` and `sites/`). Requirements: the
LocalWP app (its PHP 8.2 and WP-CLI are used), Node.js 18+, Google Chrome (for the tests).

1. `bash scripts/setup-site.sh an-khang-dental` – downloads WordPress core and the SQLite drop-in, creates the
   admin account (login and password are stored in `sites/an-khang-dental/.env`, never printed) and symlinks
   `akd-child` and `akd-core` into `runtime/an-khang-dental/wp-content/`.
2. `bash scripts/serve.sh an-khang-dental` – starts the local server on http://localhost:8882 (keep it running in
   its own terminal tab).
3. Install the three free helper plugins from wordpress.org (setup.sh only activates them):
   `bash scripts/wp.sh an-khang-dental plugin install updraftplus limit-login-attempts-reloaded wp-super-cache`
4. `bash sites/an-khang-dental/seed/setup.sh` – installs and activates Hello Elementor, the child theme, Elementor,
   Two Factor and `akd-core`; activates UpdraftPlus, Limit Login Attempts Reloaded and WP Super Cache; sets locale,
   timezone, permalinks, site name, discussion and Elementor options, then configures WP Super Cache with
   `seed/plugins-config.php`. Safe to run again: every step compares the current value first.
5. `bash sites/an-khang-dental/seed/seed.sh` – in order: Elementor Kit (Global Colors/Fonts), smoke page (draft),
   fictional authors (`linh.nguyen`, `marcus.tran`, role Author, random password that is never printed),
   5 Elementor templates (+ JSON export), pages and service pages with their images, News page + 3 posts, the Main
   and Footer menus, the Site Icon, then `wp elementor flush-css` and a purge of the page cache (cached pages would
   point at old CSS). Safe to run again: items are matched by the meta `akd_seed_key` and updated in place, never
   duplicated.
6. Open http://localhost:8882. Admin: http://localhost:8882/wp-admin/ with the account from `.env`.

Expected after step 5: 9 published pages, 3 posts, 3 services, 5 Elementor templates (+ the Default Kit),
2 authors, 0 inquiries.

**Theme switch:** content lives in `akd-core`, so switching to another theme keeps the services and inquiries.

**Elementor Site Settings keep copies:** the Kit stores a favicon (Site Identity) and Hello's header menu
(`hello_header_menu`) and writes them back to `site_icon` and the `menu-1` location whenever the Kit is saved. The
seed stores the Site Icon and the Main menu in the Kit as well (`seed/content/site-icon.php`, `menus.php`), so saving
Site Settings keeps both. If the header shows a plain fallback menu or the favicon is the default one, run
`bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/menus.php` and `.../site-icon.php`.

**Seed overwrites hand edits:** pages and templates are generated by the seed. Running `seed.sh` again overwrites
changes made in the Elementor editor on seeded items. Make lasting changes in `seed/elementor/` instead.

## Tests and code standards

```
cd qa
npm install                                   # once
SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts     # whole site suite (Chrome)
SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts --grep-invert "@form"   # no form submissions
```

- One full run submits 5 forms (4 private Inquiries + 4 local emails; the 5th is a repeated newsletter email that
  is not stored). The site accepts 5 submissions per 10 minutes per IP, so wait 10 minutes between two full runs.
- Tests that need the admin login (`@login`) are skipped unless `WP_ADMIN_USER` and `WP_ADMIN_PASSWORD` are set.
- The Global Colors test (S2-AC1) changes the Kit's Primary colour for a moment and puts it back; it runs last, in
  its own project, after every other test has finished.
- Firefox and WebKit projects (`firefox-1280`, `webkit-1280`) run only when the Playwright browsers are installed
  (`npx playwright install firefox webkit`); otherwise they are skipped.
- PHP coding standards: `"$WPP_PHP" <LocalWP>/composer.phar install` once in `sites/an-khang-dental/`, then
  `source scripts/env.sh && cd sites/an-khang-dental && "$WPP_PHP" vendor/bin/phpcs` (WordPress + PHPCompatibilityWP
  rules, text domain `akd`, prefix `akd_`). LocalWP's Composer: `/Applications/Local.app/Contents/Resources/extraResources/bin/composer/composer.phar`.
- PHP log: `bash qa/scripts/check-php-log.sh an-khang-dental`; emails: `bash qa/scripts/check-mail-log.sh an-khang-dental`.

## Email

WordPress mail never leaves the machine: the mu-plugin `no-outbound-mail.php` and the PHP `sendmail_path` of the
local server write every message to `runtime/mail/an-khang-dental/*.eml`. A real SMTP service is set up by the site
owner only, on the real host (see `handoff/RELEASE.md`).

## Limits of the local setup (SQLite, php -S)

- The database is SQLite through the SQLite Database Integration plugin, not MySQL. Everything in this site runs
  through the WordPress APIs (no hand-written SQL). Plugins that send MySQL-only SQL may fail here; UpdraftPlus
  database backups and `wp db export` behave differently on SQLite – on a MySQL host back up with UpdraftPlus.
- The PHP built-in server (`php -S`) has no `.htaccess`/mod_rewrite and does not compress CSS/JS. WP Super Cache
  therefore runs in Simple mode (PHP serves the cached HTML); use Expert mode on a real Apache/LiteSpeed host.
  Lighthouse numbers measured locally are an estimate; PageSpeed Insights on a real host is a manual check.
- One PHP process pool on one port: do not start a second server on port 8882.

## Two-factor authentication

The `two-factor` plugin is installed and active but not enforced, so automated tests can still log in.
To protect a real account: Users → Profile → Two-Factor Options → enable "Authenticator App (TOTP)" and save
backup codes.

## Security plugins and cache

- Limit Login Attempts Reloaded runs in local mode (no cloud app, no Premium, no email notifications set up).
  If an account gets locked during testing, wait for the lockout to end; do not delete the plugin options.
- UpdraftPlus is active for manual backups only; no remote storage and no schedule are configured locally.
- `DISALLOW_FILE_EDIT` is on; the admin user is not called `admin` and its display name differs from the login.
- WP Super Cache (page cache) runs in Simple mode. Pages live 30 minutes (≤ 1 hour keeps the form nonces in a
  cached page valid), gzip copies are served to browsers that accept them, logged-in users and URLs with a query
  string (form results such as `?akd_status=sent`, `?service=…`) are never cached, and saving a form submission
  (a private Inquiry) does not empty the cache. Requests from the static export (`X-Static-Export: 1`) bypass the
  cache through the add-on `akd-core/includes/wpsc-static-export.php`, only when `WP_ENVIRONMENT_TYPE` is `local`
  (on a real host the header does nothing, so nobody can skip the cache with it). Each response has an `X-WP-Super-Cache`
  header and an HTML comment, so you can see whether a page came from the cache. After editing CSS/JS or an
  option by hand, run `bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/tools/clear-page-cache.php`
  (or Settings > WP Super Cache > Delete Cache); editing content clears it automatically.

## Static copy (Vercel)

A static copy can be exported to `static/an-khang-dental/` with `bash scripts/static-export.sh an-khang-dental`
(run by the reviewer after approval). Forms, the booking estimate, the click-to-load map and the admin do not work
in the static copy. Publishing it (Git push, Vercel project) is done by the site owner – see `handoff/RELEASE.md`.

## Results and case study

Problem, approach, hand-written parts and measured results: [`docs/CASE-STUDY.md`](docs/CASE-STUDY.md).

| Measure | Value | Where measured |
| --- | --- | --- |
| Lighthouse mobile, Home | Performance 97 · Accessibility 100 · Best Practices 100 · SEO 100 · LCP 2.4 s · CLS 0 | Local WordPress, 2026-12-05 (after the final footer fixes) |
| Lighthouse mobile, Dental Implants | 98 · 100 · 100 · 100 · LCP 2.18 s · CLS 0 | Local WordPress, QA round 2 |
| Playwright (Chrome, 4 viewports, no form submissions) | 157 passed, 0 failed | Local, after the review fixes |
| PHP_CodeSniffer (WordPress + PHPCompatibilityWP) | 0 errors, 0 warnings | `akd-child` + `akd-core` |

- Static preview (Vercel): https://an-khang-dental.vercel.app/ – the booking, contact and newsletter forms are a demo there (they validate and confirm but send and store nothing); site search runs in the full WordPress build (see *Run it locally* in the [repository README](../../README.md)).

## Image credits

Full list with photographer names and links: `design/assets/CREDITS.md`. Images used on the site (`seed/images/`):

| File | Source | Used on |
| --- | --- | --- |
| clinic-treatment-room.jpg (+ -1200, -800) | Unsplash – Benyamin Bohlouli | Home hero |
| clinic-orange-chair.jpg | Unsplash – Atikah Akhtar | Why choose us background, Pricing CTA, About |
| clinic-blue-chair.jpg | Unsplash – Ozkan Guner | Book CTA band background |
| dental-mirror.jpg | Unsplash – Katarzyna Zygnerska | News post (cleaning) |
| implant-braces-models.jpg | Unsplash – Jonathan Borba | News post (braces or aligners) |
| implant-crown.jpg | Unsplash – Katarzyna Zygnerska | Dental Implants page, News post (implant day) |
| braces-aligners.jpg, teeth-whitening.jpg | Original illustrations (`design/assets/*.svg`, rendered to JPG for the Media Library) | Braces & Aligners and Teeth Whitening pages |
| akd-child/assets/img/doctors/*.svg | Original illustrations (fictional doctors) | Home, Our Team |
| site-icon-512.png, akd-child/assets/icons/* | Original tooth mark (from `design/favicon.svg`, centred), rendered to PNG with Chrome | Favicon / Site Icon |

Unsplash photos are used under the Unsplash License. Inter font: SIL OFL 1.1, self-hosted (no request to Google
Fonts). Icons: original 24 px line icons drawn for this project.
