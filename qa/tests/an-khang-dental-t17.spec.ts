import { test } from '@playwright/test';

// Merged in T18: the T17 tests (forms on pages served by WP Super Cache) now live in an-khang-dental.spec.ts,
// describe "T17 forms on cached pages". playwright.akd-t17.config.ts runs that block. This file is kept (not deleted)
// so links in the build log still resolve; it contains no checks.
test.skip('moved to an-khang-dental.spec.ts ("T17 forms on cached pages")', () => {});
