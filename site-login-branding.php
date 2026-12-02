<?php
/**
 * Plugin Name:       Site Login Branding
 * Plugin URI:        https://github.com/christopherkurth/site-login-branding
 * Description:       Brands the WordPress login screen per site with logo, background, text, link, accent and box colors and a welcome message.
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Christopher Kurth
 * Author URI:        https://christopherkurth.com/?utm_source=site-login-branding&utm_medium=wordpress-plugin&utm_campaign=author-link
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       site-login-branding
 * Domain Path:       /languages
 *
 * @package eriastudio\SiteLoginBranding
 */

// Refuse direct requests to this file; it only makes sense inside WordPress.
defined( 'ABSPATH' ) || exit;

define( 'ERIASTUDIO_SLB_VERSION', '0.2.0' );
define( 'ERIASTUDIO_SLB_FILE', __FILE__ );
define( 'ERIASTUDIO_SLB_PATH', plugin_dir_path( __FILE__ ) );
define( 'ERIASTUDIO_SLB_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/autoload.php';

// Boot on plugins_loaded instead of at include time: every plugin is loaded
// by then, so other plugins can still remove or wrap our hooks, and the
// multisite API is fully available.
add_action(
	'plugins_loaded',
	static function (): void {
		( new \eriastudio\SiteLoginBranding\Plugin() )->register();
	}
);
