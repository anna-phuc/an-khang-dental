import fs from 'node:fs';
import { defineConfig, firefox, webkit, type Project } from '@playwright/test';
import base from './playwright.config';
import { SITE } from './helpers/sites';

// An Khang Dental – whole-site suite (PLAN T18). Run from qa/:
//   SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts
//   SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts --grep-invert @form   (no form submissions)
// Projects: 4 viewports in the Google Chrome installed on the machine (channel 'chrome'), firefox-1280 and webkit-1280
// when those Playwright browsers are installed (`npx playwright install firefox webkit`; skipped otherwise), and
// "kit-color" (S2-AC1: changes the Primary Global Color, then sets it back). kit-color is the TEARDOWN of the small
// "akd-setup" project that every other project depends on, so it starts only after all of them have finished and no
// other test sees the test colour (the @setup / @kit-color tests skip themselves in every other project).
// (A project that others depend on ignores --grep / --grep-invert, which is why the normal projects are not
// dependencies of kit-color: the command-line filters still apply to them.)
if (SITE !== 'an-khang-dental') throw new Error('playwright.akd.config.ts is for SITE=an-khang-dental');

const installed = (bt: { executablePath(): string }) => {
  try {
    return fs.existsSync(bt.executablePath());
  } catch {
    return false;
  }
};

const desktop = { width: 1280, height: 800 };
const chrome = { ...base.use, channel: 'chrome' };
const others: Project[] = (base.projects ?? []).map((p) => ({ ...p, use: { ...chrome, ...p.use } }));
if (installed(firefox)) others.push({ name: 'firefox-1280', use: { ...base.use, browserName: 'firefox', viewport: desktop } });
if (installed(webkit)) others.push({ name: 'webkit-1280', use: { ...base.use, browserName: 'webkit', viewport: desktop } });

export default defineConfig({
  ...base,
  testMatch: [/an-khang-dental\.spec\.ts$/],
  outputDir: './artifacts/an-khang-dental/test-results',
  projects: [
    { name: 'akd-setup', use: { ...chrome, viewport: desktop }, grep: /@setup/, teardown: 'kit-color' },
    ...others.map((p) => ({ ...p, dependencies: ['akd-setup'] })),
    { name: 'kit-color', use: { ...chrome, viewport: desktop }, grep: /@kit-color/ },
  ],
});
