# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.4.0] - 2026-12-04

### Changed

- Renamed to Hej Login Branding. Slug and text domain are now
  `hej-login-branding`. Settings, options and hooks are unchanged; no data
  migration needed.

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
