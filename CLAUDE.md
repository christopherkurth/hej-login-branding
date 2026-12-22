# HEJ Login Branding

WordPress plugin that brands the login screen (wp-login.php) per site.
Works on single sites and multisite networks (subdirectory and domain-mapped).

## Concept

Every branded value is resolved per field in one central place.

Fields: logo, background_color, text_color, link_color, accent_color,
box_background, box_text_color, message.

Resolution order per field:

1. Network value, if the field is LOCKED in the network AND has a value
   (multisite only; locking without a value is not allowed)
2. Site setting (option `hejchris_lb_settings`)
3. Logo only, controlled by network setting `logo_priority`:
   - `site_first` (default): automatic site logo, then network logo.
     The automatic site logo is two checks: `custom_logo` (which already
     includes the block theme `site_logo`, because core filters the theme
     mod via `_override_custom_logo_theme_mod`), then the site icon
   - `network_first`: network logo, then automatic site logo
   All other fields: network value
4. WordPress default (change nothing)

Storage:
- Site: `get_option( 'hejchris_lb_settings' )`, capability `manage_options`
- Network: `get_site_option( 'hejchris_lb_network_settings' )`,
  capability `manage_network_options`
- Logos are attachment IDs. The network logo also stores the site ID of the
  media library it belongs to (resolve via switch_to_blog / restore_current_blog).

On single sites there is no network layer and no network settings screen.

Data versions: `Migration` (src/Migration.php) upgrades stored options once
per site and once per network, tracked in the autoloaded option
`hejchris_lb_db_version`. A future data change adds a `version_compare()`
step there and raises `Migration::DB_VERSION`. The old option names
from before 0.4.0 (`Migration::LEGACY_*`) may only appear in Migration, the
uninstall code and the changelogs.

Derived colors (computed at output, never stored):
- Text inside boxes (form, notices): box_text_color if set, otherwise black or
  white, whichever has the higher WCAG contrast against box_background. With
  neither set, the WordPress text color, output explicitly when text_color is
  set so the boxes do not inherit it.
- Labels inside boxes: the box text color mixed toward box_background
  (default: WordPress white) (muted), but always at least 4.5:1 contrast. If
  no muting is possible, use the full box text color. With only text_color
  set, labels and links in the boxes keep the WordPress look.
- Button text: black or white, whichever has the higher contrast against
  accent_color.
- Accent on input fields (`accent_on_input`, show password button): accent_color
  if it reaches 3:1 against the white input field (`ContrastCheck::DEFAULT_INPUT`),
  otherwise omitted. Only then the body class `hejchris-lb-has-accent-on-input`
  is set; without it the button keeps the WordPress colors.
- Box border: box_background mixed slightly toward the box text color.
  Only when box_background is set; the WordPress box shadow is removed then.
Color math (`Color`) and the derivation (`DerivedColors`) live in small classes
without WordPress dependencies.

Fixed design (only while branding is active, i.e. login.css is loaded):
border-radius 5px for the login forms, notices, input fields and the
primary button.

Admin UI: fields are grouped by area of the login screen (Logo, Page,
Form & notices including the accent color, Welcome message). The groups are
defined once (`FieldRenderer::groups()`) and used by both settings pages, each
as a tab panel. Layout: settings two thirds, preview one third, stacked below
core's 782px breakpoint.
- All panels stay in ONE form and are always submitted: saving stores every
  field, so a form or page per tab would clear the others.
- Without JS the tabs are anchor links and all panels are visible. `admin.js`
  adds the WAI-ARIA tabs roles; `role="tablist"` goes on the element inside the
  `nav`, never on the `nav` itself (landmark).
- Tabs and panels share one white surface (core's `card` class), rendered by
  `FieldRenderer::render_sections()`. One save button stays below it, a second
  one is next to the h1 (`render_header()`), outside the form: it submits it
  through `form="…"`, also without JS. It has no name, so saving must never
  depend on the button. `wp-header-end` keeps core from moving notices into the
  header row.
- Unsaved changes (`createUnsaved()` in `admin.js`): the branding fields are
  compared with their state on load (colors normalized, nonce and referer left
  out). The hints next to both buttons are rendered by the server and only
  toggle `hidden`. They are NOT live regions: `wp.a11y.speak()` announces once
  when the state becomes "changed". Iris calls `change` BEFORE it writes the
  value, so reading the field there must be deferred. Values set by script need
  a `change` event.
- Tabs are vertical next to the panel, and horizontal above it in a settings
  column below 560px (container query) or a window up to 782px. The breakpoints
  are only in `admin.css`; `admin.js` reads the flex direction for
  `aria-orientation`. Up/down only switch vertical tabs, left/right always do.
- Colors in `admin.css`: core classes first (`card`, `notice`), then core's
  `--wp-admin-*` variables with the WordPress 6.5 value as fallback (core sets
  them per color scheme on all admin screens since 7.0), otherwise the exact
  value from core's admin CSS with its source in a comment. No own colors.
- The active tab is the query argument `tab` (`FieldRenderer::TAB_ARG`, known
  groups only). `admin.js` keeps it in the URL and in `_wp_http_referer`, so it
  survives saving. A hash with a panel or field ID opens its tab as well.
- Contrast notices stay at their field. The overview above the tabs and the
  marks on the tabs point to them. Both are rendered completely by the server,
  `applyContrast()` only toggles `hidden`. The overview is NOT a live region:
  the notices at the fields are announced already.

Source line per field (`FieldRenderer::render_source()`, both pages):
- Site: "Own value" plus what applies if left empty, otherwise the inherited
  source and value, or "Locked by the network".
- Network: only what applies without a value ("WordPress default"), no line
  with a value. There is no layer above the network to tell an own value apart
  from, and "Own value" could be read as the value of a site.
- An empty box_text_color is "Automatic", not "WordPress default", because it
  is derived from box_background.
`aria-describedby` references the visible container; only its children get
`hidden` (a directly referenced hidden element would still be read out).

Notices keep their meaning: welcome message and info notices use the accent
color for the left border; error and success notices keep the WordPress
semantic colors. Input fields keep their default look; only the focus ring
uses the accent color.

Which colors apply where (by the surface an element sits on):
- On the page background (outside the box): text_color for text and labels
  (including the language switcher label), link_color for links and the
  language switcher button (text and border). The language select keeps
  the WordPress look.
- Inside the box (form, notices): box text color (own or derived) and derived
  label color; text_color never applies here;
  accent_color for interactive controls (primary button, checkbox, focus
  ring). The "Generate Password" button uses the box text color (text and
  border, transparent background). Icons like the help toggle use the box
  label color.
- On the input fields (always WordPress white): the show password button and
  its focus ring use `accent_on_input`, otherwise the WordPress colors.
Each color stays on the surface its contrast is checked against.

Colors are output only as CSS custom properties (validated hex values) that
`assets/css/login.css` consumes. No free text ever goes into CSS.
No background images. No custom CSS field. Keep the login screen minimal.

The plugin changes how the login screen LOOKS. It must never change how login
WORKS (no auth, redirect, cookie or session logic). The admin preview is an
isolated mock-up and must never put a preview mode into wp-login.php.

## Tech constraints

- PHP: minimum 8.2 (local dev runs 8.4/8.5, do not use newer syntax)
- WordPress: minimum 6.5
- Namespace: `HejChris\LoginBranding` (exactly this)
- Global prefix (options, hooks, handles): `hejchris_lb` / `hejchris-lb`,
  constants `HEJCHRIS_LB_*`
- Display name: "HEJ Login Branding" (exactly this). Only the title in the
  first line of `readme.txt` is longer (see Plugin Check below). Slug and text domain:
  `hej-login-branding`
- PSR-4 autoloading: `src/` maps to `HejChris\LoginBranding\`
- License: GPL-2.0-or-later
- No runtime Composer dependencies. Dev dependencies only.

## Commands

- `composer lint` — run PHPCS (WordPress Coding Standards + PHPCompatibility)
- `composer fix` — auto-fix what PHPCS can fix
- `composer analyse` — run PHPStan
- `composer test` — run PHPUnit unit tests (`tests/`, no WordPress loaded)

After every change to PHP files, run `composer lint` and fix all reported
issues before reporting the task as done.

Before a release, run Plugin Check on the built ZIP (`composer build`), not on
the working directory. Every error and every warning is a blocker, with one
deliberate exception: `mismatched_plugin_name`. The `readme.txt` title "HEJ Login
Branding – Custom Login Page for Multisite & Single Sites" describes the plugin
in the WordPress.org directory, while the `Plugin Name` header stays short for
the plugin list in the admin. Plugin Check reports any difference between the
two. Do not align them to silence it.

## Screenshots

The WordPress.org screenshots (`.wordpress-org/screenshot-1.png` to
`screenshot-4.png`, captions in `== Screenshots ==` of `readme.txt`) are
generated, never edited by hand:

    cd tools/screenshots
    npm ci
    npx playwright install chromium
    npm run screenshots

`screenshots.mjs` photographs the tag in `PLUGIN_TAG` (the stable release,
via `git archive`) in a throwaway WordPress Playground multisite
(`WP_VERSION`, `PHP_VERSION`), never the MAMP install. Test data is in
`tools/screenshots/data/` (`setup.php`, demo logos); `env.php` only switches
off core update nags of the environment, never anything of the plugin.
Raise `PLUGIN_TAG` after a release and run it again; two runs must give
identical images. `tools/` is `export-ignore` and must stay out of
`.wordpress-org/`, which goes to the SVN `assets/` folder.

## Local development

Set `SCRIPT_DEBUG` to `true` in the local `wp-config.php`. `AssetVersion` then
uses the modification time of each CSS and JS file as its version instead of
`HEJCHRIS_LB_VERSION`, so the browser does not keep outdated files between
releases. Always get asset versions from `AssetVersion::get()`.

## Coding rules

- Follow WordPress Coding Standards (WPCS 3): tabs, Yoda conditions,
  long array syntax `array()`, full docblocks.
- Strict return types. Do NOT add parameter types to hook callbacks
  (other plugins may pass unexpected types); validate inside instead.
- Front-end links: `home_url()`. Never `get_site_url()` for user-facing links.
- Never hardcode URLs or paths. Use `home_url()`, `plugins_url()`,
  `plugin_dir_path()`.
- Store attachment IDs, never attachment URLs.
- All user-facing strings translatable with the text domain.
- Must work without multisite. Never assume `is_multisite()`.

## Security rules (mandatory)

- Sanitize on input, escape on output, as late as possible, context-specific
  (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
- Settings via the Settings API with a `sanitize_callback`.
- Capability check (`manage_options`) for every admin screen and action.
- Colors: `sanitize_hex_color()`. Never output unvalidated values into CSS.
- On wp-login.php: inline CSS only via `wp_add_inline_style()` with validated
  values. In admin screens, a `style` attribute is acceptable for validated
  values escaped with `esc_attr()`.
- Database access only via WordPress APIs or `$wpdb->prepare()`.
- No `eval`, `extract`, `create_function`, or dynamic includes.

## Workflow

- Do not edit `vendor/`. Do not add dependencies without asking.
- Comment the WHY, not the WHAT: explain non-obvious decisions, security
  choices (escaping, sanitizing, capability and nonce checks), WordPress
  quirks and references (WCAG, core files) directly in the code. Every class
  gets a docblock describing its role. No comments that only restate the code.
- Keep changes small and focused on the task.
- After every change to `src/`, run `composer test`. Never adjust a test
  expectation to make it pass; investigate the code and report the finding.
- A PostToolUse hook (.claude/hooks/check-php.sh) runs PHPCS on every edited
  PHP file and the unit tests for changes in src/ or tests/. Treat its
  output like a failing check and fix the reported issues.
- Releases: annotated tag `x.y.z` with the message "HEJ Login Branding x.y.z".
  The title of the GitHub release is `vx.y.z` (set by `release.yml`), without
  the plugin name.
- No attribution in commits or PRs: no Co-Authored-By trailer, no
  ‚Generated with Claude Code‘ line.
