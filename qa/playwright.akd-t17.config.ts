import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// T17 (an-khang-dental) – WP Super Cache: pages come from the cache and the forms still work on cached pages.
// Since T18 the tests live in tests/an-khang-dental.spec.ts (describe "T17 forms on cached pages"); this config runs
// only that block, in Chrome installed on the machine (channel: 'chrome').
// Run: cd qa && SITE=an-khang-dental npx playwright test -c playwright.akd-t17.config.ts
// Each run submits 4 forms (booking, contact, newsletter, contact with JavaScript off) + 1 repeated newsletter sign-up
// → 4 private akd_inquiry records + 4 emails in runtime/mail/, and 3 "sent at once" submissions that are rejected
// (limit: 5 accepted submissions per 10 minutes per IP – do not combine with a full run within 10 minutes).
export default defineConfig({
  ...base,
  testMatch: [/an-khang-dental\.spec\.ts$/],
  grep: /T17/,
  outputDir: './artifacts/an-khang-dental/t17-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
