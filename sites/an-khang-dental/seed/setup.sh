#!/usr/bin/env bash
# Configure An Khang Dental on the local site. Idempotent: every step checks the current
# state first and only changes what differs. Nothing is deleted.
# Usage (from the project root or anywhere): bash sites/an-khang-dental/seed/setup.sh
# Requires: bash scripts/setup-site.sh an-khang-dental has run (WordPress installed, akd-child/akd-core symlinked).
set -euo pipefail

SLUG="an-khang-dental"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# set_opt <name> <value>: update an option only when it differs.
set_opt() {
  local current
  current="$(wp option get "$1" 2>/dev/null || true)"
  if [ "$current" != "$2" ]; then
    wp option update "$1" "$2" --quiet
    echo "• option $1 = '$2'"
  fi
}

# set_json_opt <name> <json>: update an array option (compared as JSON) only when it differs.
set_json_opt() {
  local current
  current="$(wp option get "$1" --format=json 2>/dev/null || true)"
  if [ "$current" != "$2" ]; then
    wp option update "$1" "$2" --format=json --quiet
    echo "• option $1 = $2"
  fi
}

# set_const <NAME> <raw value> <value as printed by wp config get>
set_const() {
  local current
  current="$(wp config get "$1" --type=constant 2>/dev/null || true)"
  if [ "$current" != "$3" ]; then
    wp config set "$1" "$2" --raw --type=constant --quiet
    echo "• wp-config $1 = $2"
  fi
}

# draft_by_slug <post_type> <slug>: move a default sample item to draft (never delete).
draft_by_slug() {
  local id
  id="$(wp post list --post_type="$1" --name="$2" --post_status=publish --format=ids)"
  if [ -n "$id" ]; then
    wp post update "$id" --post_status=draft --quiet
    echo "• $1 '$2' (#$id) -> draft"
  fi
}

# ensure_theme <slug>: install from wordpress.org when missing.
ensure_theme() { wp theme is-installed "$1" || wp theme install "$1"; }

# ensure_plugin <slug>: install from wordpress.org when missing, then activate.
ensure_plugin() {
  wp plugin is-installed "$1" || wp plugin install "$1"
  wp plugin is-active "$1" || wp plugin activate "$1"
}

echo "== An Khang Dental setup =="

# 1) Plugins: own data plugin + SQLite integration (already installed by setup-site.sh),
#    Elementor (free) and Two Factor (installed and active, NOT enforced for any account).
wp plugin is-active sqlite-database-integration || wp plugin activate sqlite-database-integration
wp plugin is-active akd-core || wp plugin activate akd-core
ensure_plugin elementor
ensure_plugin two-factor

# 1b) Security/backup plugins chosen by the user (plan/cross-site-requirements.md item 7).
#     Already installed in the runtime: activate only (no install here), local mode, no account,
#     no cloud/remote storage. wp-super-cache: page cache (T17), configured in step 10.
activate_only() {
  if ! wp plugin is-installed "$1"; then
    echo "! $1 is not installed – install it from wordpress.org first (see README)" >&2
    return 0
  fi
  wp plugin is-active "$1" || wp plugin activate "$1"
}
activate_only updraftplus
activate_only limit-login-attempts-reloaded
activate_only wp-super-cache

# 2) Parent theme Hello Elementor, then the child theme
ensure_theme hello-elementor
if [ "$(wp theme list --status=active --field=name --skip-update-check)" != "akd-child" ]; then
  wp theme activate hello-elementor
  wp theme activate akd-child
fi

# 3) Language, time, site identity (English only)
#    An empty WPLANG means en_US (no language pack needed).
set_opt WPLANG ""
set_opt timezone_string "America/Los_Angeles"
set_opt date_format "F j, Y"
set_opt time_format "g:i a"
set_opt start_of_week "0"
set_opt blogname "An Khang Dental"
set_opt blogdescription "Gentle family dentistry in San Jose"

# 4) Users: no public registration; avatars off (no Gravatar request)
set_opt users_can_register "0"
set_opt default_role "subscriber"
set_opt show_avatars "0"

# 4b) Administrator display name must differ from the login (the login is never shown on the site)
for uid in $(wp user list --role=administrator --field=ID); do
  login="$(wp user get "$uid" --field=user_login)"
  if [ "$(wp user get "$uid" --field=display_name)" = "$login" ] || [ "$(wp user meta get "$uid" nickname)" = "$login" ]; then
    wp user update "$uid" --display_name="Clinic Office" --nickname="Clinic Office" --first_name="Clinic" --last_name="Office" --quiet
    echo "• administrator #$uid display name -> Clinic Office"
  fi
done

# 5) Discussion: no comments or pings on new content (akd-core also forces them closed)
set_opt default_comment_status "closed"
set_opt default_ping_status "closed"
set_opt default_pingback_flag "0"

# 6) Permalinks /%postname%/ (+ rebuild rules so the Service CPT routes resolve)
if [ "$(wp option get permalink_structure)" != "/%postname%/" ]; then
  wp rewrite structure '/%postname%/' --quiet
  echo "• permalink_structure = /%postname%/"
fi
wp rewrite flush --quiet

# 7) Default sample content -> draft (kept, not deleted)
draft_by_slug post hello-world
draft_by_slug page sample-page

# 8) Elementor settings
#    Fonts are self-hosted by akd-child, so Google Fonts are off. Old color/typography schemes off
#    (Global Colors/Fonts of the Kit are used instead). Elementor may be used on pages, posts and services.
set_opt elementor_google_font "0"
set_opt elementor_disable_color_schemes "yes"
set_opt elementor_disable_typography_schemes "yes"
set_json_opt elementor_cpt_support '["page","post","akd_service"]'
#    Performance settings (Elementor > Settings > Performance in 4.4.2)
set_opt elementor_css_print_method "external"
set_opt elementor_optimized_image_loading "1"
set_opt elementor_optimized_gutenberg_loading "1"
set_opt elementor_lazy_load_background_images "1"
set_opt elementor_local_google_fonts "0"
set_opt elementor_font_display "swap"
#    Experiments (names as registered by Elementor 4.4.2), written explicitly so they do not depend on
#    "new site" defaults: Flexbox Container, inline SVG icons (no Font Awesome/eicons font files),
#    optimized DOM markup, extra breakpoints. Alpha/dev experiments are left at their default.
for exp in container e_font_icon_svg e_optimized_markup additional_custom_breakpoints; do
  set_opt "elementor_experiment-$exp" "active"
done

# 9) wp-config hardening/debug flags (value as printed by `wp config get`)
set_const DISALLOW_FILE_EDIT true 1
set_const WP_DEBUG true 1
set_const WP_DEBUG_LOG true 1
set_const WP_DEBUG_DISPLAY false ""

# 10) WP Super Cache (T17): simple/PHP mode, 30-minute pages, no cache for logged-in users or URLs with
#     a query (form results), gzip copies, add-on that bypasses the cache for the static export.
#     Settings live in wp-content/wp-cache-config.php, so a PHP file sets them (idempotent).
if wp plugin is-active wp-super-cache; then
  wp eval-file "$ROOT/sites/$SLUG/seed/plugins-config.php"
fi

echo "✓ Setup done: $(wp option get home)"
