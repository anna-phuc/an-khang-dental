#!/usr/bin/env bash
# Seed content for An Khang Dental. Idempotent: Elementor items are matched by the meta
# `akd_seed_key` and updated in place; nothing is deleted.
# Usage (from anywhere): bash sites/an-khang-dental/seed/seed.sh
# Requires: seed/setup.sh has run (Elementor, akd-core and akd-child active).
# Note: re-running overwrites hand edits made in the Elementor editor on seeded items.
set -euo pipefail

SLUG="an-khang-dental"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
SEED_DIR="$ROOT/sites/$SLUG/seed"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== An Khang Dental seed =="

wp plugin is-active elementor || { echo "Elementor is not active – run seed/setup.sh first" >&2; exit 1; }
wp plugin is-active akd-core || { echo "akd-core is not active – run seed/setup.sh first" >&2; exit 1; }

# 1) Elementor Kit: Global Colors, Global Fonts, layout, breakpoints, theme styles (design/elementor-kit.json)
wp eval-file "$SEED_DIR/elementor/kit.php"

# 2) Smoke page (draft, T03): proves Elementor renders seeded data on SQLite
wp eval-file "$SEED_DIR/elementor/smoke.php"

# 3) Fictional authors who sign every public page and post (never the administrator)
wp eval-file "$SEED_DIR/content/users.php"

# 3b) Settings → An Khang Dental settings: clinic details + business wording (BE-AKD-01/03).
#     Written once with the defaults; values saved in wp-admin are never overwritten.
wp eval-file "$SEED_DIR/content/settings.php"

# 4) Five reusable Elementor templates + JSON export (T09); imports the seed images on first run
wp eval-file "$SEED_DIR/elementor/templates.php"

# 5) Pages built with the templates (T10–T13), the three services (T12) and Book an appointment (R5)
for page in home services pricing services-detail our-team about contact book-appointment about-this-project privacy-policy; do
  wp eval-file "$SEED_DIR/elementor/pages/$page.php"
done

# 5b) Service catalog = Service posts with price meta (BE-AKD-02): adds the three services without a
#     page of their own; catalog fields are written once per service (wp-admin edits are kept).
wp eval-file "$SEED_DIR/content/services-catalog.php"

# 6) News: posts page + three articles (T13), then menus (T13)
wp eval-file "$SEED_DIR/content/posts.php"

# 6a) BE-AKD-R3-02: [akd_price …] left in block-editor posts/pages (e.g. hand-edited articles) → price tokens,
#     shown as the price in the block editor. Only post_content changes; Elementor data is not touched.
#     Back up first: bash scripts/backup-site.sh an-khang-dental
wp eval-file "$SEED_DIR/content/price-tokens.php"
wp eval-file "$SEED_DIR/content/menus.php"

# 6b) Site Icon / favicon (T20): imports seed/images/site-icon-512.png once and sets `site_icon`
wp eval-file "$SEED_DIR/content/site-icon.php"

# 6c) Image sizes added later by the theme (akd-hero 640×480, QC r1): create only the missing files
#     of the JPEG photos; nothing is deleted or regenerated twice. The Site Icon (PNG) is left out:
#     its sizes (32/180/192/270) come from WP_Site_Icon and a plain regenerate would drop them.
JPEG_IDS="$(wp post list --post_type=attachment --post_mime_type=image/jpeg --format=ids)"
if [ -n "$JPEG_IDS" ]; then
  # shellcheck disable=SC2086 # one argument per attachment ID
  wp media regenerate $JPEG_IDS --only-missing --skip-delete --yes
fi

# 7) Regenerate Elementor CSS on the next page view
wp elementor flush-css

# 8) Cached pages would still point at the old Elementor CSS: purge the WP Super Cache page cache
#    (same as "Delete Cache" in its settings; only regenerable HTML, no content)
wp eval-file "$SEED_DIR/tools/clear-page-cache.php"

echo "✓ Seed done"
