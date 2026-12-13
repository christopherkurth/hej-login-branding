# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Tested up to WordPress 7.2.

## [0.5.1] - 2026-12-08

### Fixed

- The "Generate Password" button on the password reset screen is readable on a
  dark box background. It uses the text color of the form instead of the
  WordPress blue, also on hover and focus.
- The show password button is visible with a light accent color. It sits on the
  white input field, so it uses the accent color only if it reaches 3:1 there
  (WCAG 1.4.11). Otherwise it keeps the WordPress color.

## [0.5.0] - 2026-12-08

### Added

- Form text color: an own text color for the login form and the notices,
  with the same fallback chain and network lock as the other fields. Without
  it, black or white is still chosen to match the box background.
- Contrast notice for the form text color against the box background (4.5:1).
  Without a box background, the white form and the light red error notice of
  WordPress are both checked.
- Overview of all contrast notices above the settings, with links to the
  affected fields, and a mark on their tabs. Both follow unsaved changes.
- Each field on the site settings shows where its value comes from: own value,
  network, this site, WordPress default or locked by the network. This follows
  unsaved changes.
- A second save button next to the page title on both settings screens.
- A hint next to both save buttons while there are unsaved changes, and a
  warning before leaving the page with them.

### Changed

- The page text color no longer applies inside the login form and the notices.
  For light text in the form, use the new form text color.
- Labels and the box border are derived from the form text color when it is
  set.
- The settings are grouped in tabs by area of the login screen. All tabs are
  saved together, and the active tab stays open after saving. The accent color
  is now under "Form & notices".
- The settings use two thirds of the width, the preview one third.
- The preview adjusts its height to its content (at least 820px) instead of
  scrolling inside the frame.
- The settings screens follow the admin color scheme (WordPress 7.0 or later).
- Network settings: the lock says what it does, and the hint that a lock needs
  a value is shown at the empty field.
- The plugin name is now written HEJ Login Branding. Slug, text domain and
  settings are unchanged.

### Fixed

- Light page text was unreadable on the white WordPress form when no box
  background was set.
- The language switcher button is readable with a light link color in older
  WordPress versions such as 6.5, where the button has a light gray background.
- The checked "Remember Me" checkbox no longer looks empty in the preview when
  no accent color is set. The login screen itself was not affected.
- The lower part of the preview can be reached in low windows: the preview only
  stays in place while scrolling when it fits into the window.

## [0.4.0] - 2026-12-04

### Changed

- Renamed to Hej Login Branding. Slug and text domain are now
  `hej-login-branding`.
- Internal namespace, prefix and options switched to HejChris: namespace
  `HejChris\LoginBranding` (was `eriastudio\SiteLoginBranding`), prefix
  `hejchris_lb` (was `eriastudio_slb`), constants `HEJCHRIS_LB_*`, options
  `hejchris_lb_settings` and `hejchris_lb_network_settings`. Existing
  settings are taken over automatically, once per site and per network; the
  data version is stored in `hejchris_lb_db_version`.
- For developers: the plugin has no public hooks, so none were renamed.
  Body classes, CSS classes and CSS custom properties on the login screen
  now use `hejchris-lb-` instead of `eriastudio-slb-` (for example
  `hejchris-lb-active`, `--hejchris-lb-accent-color`). Custom CSS that
  targets the old names needs to be updated.

## [0.3.0] - 2026-12-02

### Changed

- Renamed to ERIA Login Branding for the WordPress.org review. Slug and text
  domain are now `eria-login-branding`. Settings, options and hooks are
  unchanged.

### Removed

- Bundled translations; translations will be provided via
  translate.wordpress.org.

## [0.2.0] - 2026-12-02

### Added

- Branding for more login screen elements: the language switcher button
  (link color), the checked "Remember Me" checkbox and the show password
  button (accent color), and the help toggle added in WordPress 7.1 (box
  label color, accent color on hover and focus).
- The preview shows the language switcher, a checked "Remember Me"
  checkbox, the show password button and the help toggle.
- The contrast check covers the default color of the language switcher
  button when no link color is set.

### Changed

- Use WordPress core functions for uninstall, admin notices and the block theme
  site logo; no behavior change. Props threadi.

### Fixed

- The admin preview loads its document from an admin URL instead of
  `srcdoc`, so its styles also load in WordPress Playground.

## [0.1.0] - 2026-11-29

### Added

- Per-site branding of the login screen: logo, background, text, link and
  accent colors, box background and a welcome message.
- Per-field fallback chain: locked network value, site setting, automatic
  site logo or network value, WordPress default.
- Network defaults on multisite, with per-field locks and a logo priority
  setting (`site_first` or `network_first`).
- Derived colors following WCAG contrast rules for box text, labels, button
  text and box border.
- Contrast notices in the settings screens.
- Live preview as an isolated mock-up in the settings screens.
- Translation support via the `languages/` folder.
- Uninstall routine that removes the plugin's options on all sites and
  networks.
