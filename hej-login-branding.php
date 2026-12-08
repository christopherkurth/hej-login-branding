<?php
/**
 * Plugin Name:       HEJ Login Branding
 * Plugin URI:        https://github.com/christopherkurth/hej-login-branding
 * Description:       Brands the WordPress login screen per site with logo, background, text, link, accent and box colors and a welcome message.
 * Version:           0.5.1
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Christopher Kurth
 * Author URI:        https://christopherkurth.com/?utm_source=wordpress&utm_medium=plugin&utm_campaign=hej-login-branding
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hej-login-branding
 *
 * @package HejChris\LoginBranding
 */

// Refuse direct requests to this file; it only makes sense inside WordPress.
defined( 'ABSPATH' ) || exit;

define( 'HEJCHRIS_LB_VERSION', '0.5.1' );
define( 'HEJCHRIS_LB_FILE', __FILE__ );
define( 'HEJCHRIS_LB_PATH', plugin_dir_path( __FILE__ ) );
define( 'HEJCHRIS_LB_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/autoload.php';

// Boot on plugins_loaded instead of at include time: every plugin is loaded
// by then, so other plugins can still remove or wrap our hooks, and the
// multisite API is fully available.
add_action(
	'plugins_loaded',
	static function (): void {
		( new \HejChris\LoginBranding\Plugin() )->register();
	}
);
