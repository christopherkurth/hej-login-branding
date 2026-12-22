=== HEJ Login Branding – Custom Login Page for Multisite & Single Sites ===
Contributors: christopherkx
Tags: multisite, network, login, branding, custom login
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Per-site login branding for Multisite: network defaults, optional locks, site overrides and WCAG contrast checks.

== Description ==

HEJ Login Branding brands the login screen (`wp-login.php`) per site, on single sites and multisite networks.

It changes how the login screen looks. It does not change how login works: no authentication, redirect, cookie or session logic.

= Features =

* **Fields:** logo, background color, text color, link color, accent color, box background, form text color and a welcome message. The message allows `strong`, `em` and `a href` and is shown on the login view only. The logo links to the site's home URL, and the link text is the site name.
* **Fallback chain per field:**
    1. Network value, if the field is locked in the network and has a value (multisite only)
    2. Site setting
    3. For the logo: the site's own logo (custom logo, site logo, site icon) or the network logo, in the order set by the network's logo priority. For all other fields: the network value
    4. WordPress default
* **Network defaults (multisite):** network-wide values for every field. A field can be locked for all sites, but only when it has a value. The logo priority is either `site_first` (default) or `network_first`. The network logo comes from the media library of the main site.
* **Form text color:** an own text color for the form and the notices, separate from the text color of the page. Left empty, it is chosen to match the box background.
* **Settings screens:** the fields are grouped in tabs by area of the login screen, next to a live preview, and are saved together. Each field on the site settings shows where its value comes from and, on multisite, whether the network has locked it. In the network settings, each field has its own lock.
* **Derived colors (WCAG):** the plugin computes these at output time and never stores them. Without a form text color, text in the form and notices is black or white, whichever contrasts more with the box background. Without a box background, it keeps the WordPress color. Labels are muted toward the box background but keep at least 4.5:1. Button text is black or white, whichever contrasts more with the accent color. The box border is derived from the box background and the text color in the box. The button hover color is derived from the accent color.
* **Login screen elements:** each color stays on the surface its contrast is checked against. On the page background, the language switcher button uses the link color. Inside the form, the checked "Remember Me" checkbox uses the accent color, the "Generate Password" button uses the text color of the form, and the help toggle added in WordPress 7.1 uses the label color, with the accent color on hover and focus. The show password button sits on the white input field and uses the accent color only if it reaches 3:1 there; otherwise it keeps the WordPress color.
* **Contrast notices:** in the settings, the plugin checks text and link color against the page background (4.5:1), the form text color against the box background (4.5:1) and the accent color against the box background (3:1). Each notice appears at the field the admin can change, which takes network-locked fields into account. An overview above the tabs links to all affected fields.
* **Live preview:** an isolated mock-up of the login screen in a sandboxed iframe, including the language switcher, a checked "Remember Me" checkbox, the show password button and the help toggle. It shows unsaved changes. It is not `wp-login.php`, and the plugin adds no preview mode to the real login screen.
* **Single site and multisite:** built for per-site domains (no hard-coded URLs, logos stored as attachment IDs); tested with subdirectory multisite and single sites. The network settings screen only exists on multisite.
* **Minimal output:** colors are passed only as validated hex values in CSS custom properties. While branding is active, forms, notices, inputs and the primary button get a 5px border radius. There are no background images and no custom CSS field.
* **Uninstall:** deleting the plugin removes its options on every site and network. Media attachments are kept.

= Settings =

* Site: **Settings → Login Branding** (capability `manage_options`)
* Network: **Network Admin → Settings → Login Branding** (capability `manage_network_options`)

= Translations =

Translations are provided via translate.wordpress.org.

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New Plugin** and search for "HEJ Login Branding". Or click **Upload Plugin** and upload `hej-login-branding-x.y.z.zip` from the release.
2. Click **Install Now**.
3. Activate the plugin, either per site or network-wide.

== Frequently Asked Questions ==

= Does the plugin change how login works? =

No. It changes how the login screen looks. It does not change how login works: no authentication, redirect, cookie or session logic.

= Does it work with domain-mapped multisite networks? =

It is built for per-site domains (no hard-coded URLs, logos stored as attachment IDs). It has been tested with subdirectory multisite and single sites.

= Where are the settings? =

On each site under **Settings → Login Branding**. On multisite, the network defaults are under **Network Admin → Settings → Login Branding**.

= Is the live preview the real login screen? =

No. The preview is an isolated mock-up of the login screen in a sandboxed iframe. It is not `wp-login.php`, and the plugin adds no preview mode to the real login screen.

= Can I add background images or custom CSS? =

No. There are no background images and no custom CSS field. Colors are passed only as validated hex values in CSS custom properties.

= What happens when I delete the plugin? =

Deleting the plugin removes its options on every site and network. Media attachments are kept.

== Screenshots ==

1. Branded login screen with logo, colors and welcome message.
2. Site settings: each field shows where its value comes from and whether the network has locked it, next to a live preview.
3. Network settings: defaults for all sites, with a lock for each field.
4. Contrast notices: an overview links to every field that misses the WCAG 2.1 AA contrast, and the affected tabs are marked.

== Changelog ==

= 0.5.1 =

* Fixed: the "Generate Password" button on the password reset screen was hard to read on a dark box background. It now uses the text color of the form.
* Fixed: the show password button was hard to see with a light accent color. It now uses the accent color only if it has enough contrast to the white input field.

= 0.5.0 =

* New: form text color for the login form and the notices, with its own contrast check.
* New: settings in tabs, with an overview of contrast notices, the source of each value and a hint about unsaved changes.
* Changed: the text color of the page no longer applies inside the login form and the notices. Use "Form text color" there.
* Changed: more room for the settings, and the preview adjusts its height to its content.
* Fixed: light page text was unreadable on the white WordPress form when no box background was set.
* Fixed: the language switcher button was hard to read with a light link color in older WordPress versions such as 6.5.
* Fixed: preview of the "Remember Me" checkbox without an accent color, and access to the lower part of the preview in low windows.
* The plugin name is now written HEJ Login Branding. The slug is unchanged.

= 0.4.0 =

* Renamed to Hej Login Branding. Slug and text domain are now `hej-login-branding`.
* Internal namespace, prefix and options switched to HejChris. Existing settings are taken over automatically.
* For developers: no hooks were renamed (the plugin has none). Body classes, CSS classes and CSS custom properties on the login screen now start with `hejchris-lb-` instead of `eriastudio-slb-`; update custom CSS that targets the old names.

= 0.3.0 =

* Renamed to ERIA Login Branding for the WordPress.org review.
* Removed bundled translations; translations will be provided via translate.wordpress.org.

= 0.2.0 =

* The language switcher button, the "Remember Me" checkbox, the show password button and the help toggle (WordPress 7.1) now follow your colors.
* The live preview shows these elements too.
* The contrast check also covers the language switcher button when no link color is set.
* The live preview now also works in WordPress Playground.
* Uses more WordPress core functions internally; no visible change. Props threadi.

= 0.1.0 =

* Per-site branding of the login screen: logo, background, text, link and accent colors, box background and a welcome message.
* Per-field fallback chain: locked network value, site setting, automatic site logo or network value, WordPress default.
* Network defaults on multisite, with per-field locks and a logo priority setting (`site_first` or `network_first`).
* Derived colors following WCAG contrast rules for box text, labels, button text and box border.
* Contrast notices in the settings screens.
* Live preview as an isolated mock-up in the settings screens.
* Translation support via the `languages/` folder.
* Uninstall routine that removes the plugin's options on all sites and networks.

== Upgrade Notice ==

= 0.5.0 =

The text color of the page no longer applies inside the login form and the notices. If you want light text in the form, set the new "Form text color".
