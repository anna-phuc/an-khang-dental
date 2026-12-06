# An Khang Dental

Family dental clinic – Elementor (free) with custom widgets, a child theme and a data plugin.

Portfolio demo website – not a real business. All people and companies on the site are fictional.

- **Live static preview (Vercel):** _add the link after the first deploy_
- **Full case study, features and screenshots:** [sites/an-khang-dental/README.md](sites/an-khang-dental/README.md)

## What is in this repository

| Path | Content |
| --- | --- |
| `sites/an-khang-dental/wp-content/themes/` | Child theme written for this site |
| `sites/an-khang-dental/wp-content/plugins/` | Plugin(s) written for this site (data, blocks/widgets, forms, settings) |
| `sites/an-khang-dental/seed/` | Idempotent WP-CLI seed that builds the whole site from scratch |
| `sites/an-khang-dental/handoff/` | Plan, design, build log, QA and review reports of the AI agent team |
| `static/an-khang-dental/` | Static export of the WordPress site, deployed to Vercel (Root Directory) |
| `scripts/`, `shared/` | Local tooling: install, serve, WP-CLI wrapper, static export |
| `qa/` | Playwright, axe and Lighthouse checks |

## Run it locally

Needs the PHP 8.2 + WP-CLI bundled with LocalWP (no Docker, no MySQL – SQLite).

```bash
bash scripts/setup-site.sh an-khang-dental
bash scripts/serve.sh an-khang-dental
```

Then rebuild the static copy with `cd sites/an-khang-dental && bash ../../scripts/static-export.sh an-khang-dental`.
