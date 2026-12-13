<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/banner-dark.png">
  <source media="(prefers-color-scheme: light)" srcset=".github/banner-light.png">
  <img src=".github/banner-light.png" width="100%" alt="HEJ Login Branding – per-site login branding for WordPress Multisite">
</picture>

[![CI](https://github.com/christopherkurth/hej-login-branding/actions/workflows/ci.yml/badge.svg)](https://github.com/christopherkurth/hej-login-branding/actions/workflows/ci.yml)
[![Version](https://img.shields.io/wordpress/plugin/v/hej-login-branding)](https://wordpress.org/plugins/hej-login-branding/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/hej-login-branding)](https://wordpress.org/plugins/hej-login-branding/)
[![PHP](https://img.shields.io/wordpress/plugin/required-php/hej-login-branding)](https://wordpress.org/plugins/hej-login-branding/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/hej-login-branding)](https://wordpress.org/plugins/hej-login-branding/)
[![Rating](https://img.shields.io/wordpress/plugin/rating/hej-login-branding)](https://wordpress.org/support/plugin/hej-login-branding/reviews/)

[![Try in Playground: Multisite](https://img.shields.io/badge/Try%20in%20Playground-Multisite-CEF453?labelColor=0E0E0E&color=CEF453&logo=wordpress&logoColor=white)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/christopherkurth/hej-login-branding/main/.wordpress-org/blueprints/blueprint.json)
[![Try in Playground: Single site](https://img.shields.io/badge/Try%20in%20Playground-Single%20site-CEF453?labelColor=0E0E0E&color=CEF453&logo=wordpress&logoColor=white)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/christopherkurth/hej-login-branding/main/.github/blueprints/single-site.json)

# HEJ Login Branding

A WordPress plugin that brands the login screen (`wp-login.php`) per site, on
single sites and multisite networks.

It changes how the login screen looks. It does not change how login works: no
authentication, redirect, cookie or session logic.

## Features

- **Fields:** logo, background color, text color, link color, accent color,
  box background, form text color and a welcome message. The message allows
  `strong`, `em` and `a href` and is shown on the login view only. The logo
  links to the site's home URL, and the link text is the site name.
- **Fallback chain per field:**
  1. Network value, if the field is locked in the network and has a value
     (multisite only)
  2. Site setting
  3. For the logo: the site's own logo (custom logo, site logo, site icon) or
     the network logo, in the order set by the network's logo priority.
     For all other fields: the network value
  4. WordPress default
- **Network defaults (multisite):** network-wide values for every field. A
  field can be locked for all sites, but only when it has a value. The logo
  priority is either `site_first` (default) or `network_first`. The network
  logo comes from the media library of the main site.
- **Derived colors (WCAG):** the plugin computes these at output time and
  never stores them.
  - Without a form text color, text in the form and notices is black or
    white, whichever contrasts more with the box background. Without a box
    background, it keeps the WordPress color.
  - Labels are muted toward the box background but keep at least 4.5:1.
  - Button text is black or white, whichever contrasts more with the accent
    color.
  - The box border is derived from the box background and the text color in
    the box. The button hover color is derived from the accent color.
- **Contrast notices:** in the settings, the plugin checks text and link color
  against the page background (4.5:1), the form text color against the box
  background (4.5:1) and the accent color against the box background (3:1).
  Each notice appears at the field the admin can change,
  which takes network-locked fields into account.
- **Live preview:** an isolated mock-up of the login screen in a sandboxed
  iframe. It shows unsaved changes. It is not `wp-login.php`, and the plugin
  adds no preview mode to the real login screen.
- **Single site and multisite:** built for per-site domains (no hard-coded
  URLs, logos stored as attachment IDs); tested with subdirectory multisite
  and single sites. The network settings screen only exists on multisite.
- **Minimal output:** colors are passed only as validated hex values in CSS
  custom properties. While branding is active, forms, notices, inputs and the
  primary button get a 5px border radius. There are no background images and
  no custom CSS field.
- **Uninstall:** deleting the plugin removes its options on every site and
  network. Media attachments are kept.

## Try it

The Playground badges above open a demo in your browser, with the plugin from
the WordPress.org plugin directory. Nothing is installed on your computer.

- **Multisite:** opens the network settings. The network sets the colors and
  locks the accent color. The site `/demo/` overrides the page colors, so its
  settings show own, inherited and locked values side by side.
- **Single site:** opens the site settings with example colors.

To see the branded login screen, log out.

## Settings

- Site: **Settings → Login Branding** (capability `manage_options`)
- Network: **Network Admin → Settings → Login Branding** (capability
  `manage_network_options`)

## Requirements

- PHP 8.2 or later
- WordPress 6.5 or later

## Installation

The plugin is in the
[WordPress.org plugin directory](https://wordpress.org/plugins/hej-login-branding/).
In your WordPress admin, go to **Plugins → Add New Plugin**, search for
"HEJ Login Branding", install it and activate it, either per site or
network-wide. Updates then come through WordPress.

To install a specific release from GitHub instead:

1. Download `hej-login-branding-x.y.z.zip` from the release you want on the
   GitHub releases page. It unpacks to `hej-login-branding/`.
2. In your WordPress admin, go to **Plugins → Add New Plugin → Upload
   Plugin** and upload the ZIP. Or unpack it to
   `wp-content/plugins/hej-login-branding`.
3. Activate the plugin, either per site or network-wide.

Running the plugin does not require `composer install`, because it ships its
own autoloader.

Do not install from the automatic **Code → Download ZIP** archive. It unpacks
to a folder with a different name, so later updates would not replace the
right folder.

## Translations

Translations are provided via translate.wordpress.org.

## Development

```sh
composer install    # install the development tools
composer lint       # PHPCS (WordPress Coding Standards + PHPCompatibility)
composer fix        # auto-fix what PHPCS can fix
composer analyse    # PHPStan
composer test       # PHPUnit unit tests (no WordPress loaded)
```

The repository includes a [Claude Code](https://claude.com/claude-code) hook
in `.claude/hooks/check-php.sh`. After every file edit, it runs PHPCS on the
edited PHP file. When the file is in `src/` or `tests/`, it also runs the unit
tests. It needs the PHP CLI and the installed development dependencies.

## Author

Christopher Kurth, [christopherkurth.com](https://christopherkurth.com)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
