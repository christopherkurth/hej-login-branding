<?php
/**
 * Plugin Name:       Site Login Branding
 * Description:       Brands the WordPress login screen per site with the site's own logo, link and name.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            eria.studio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       site-login-branding
 *
 * @package eriastudio\SiteLoginBranding
 */

defined( 'ABSPATH' ) || exit;

define( 'ERIASTUDIO_SLB_VERSION', '0.1.0' );
define( 'ERIASTUDIO_SLB_FILE', __FILE__ );
define( 'ERIASTUDIO_SLB_PATH', plugin_dir_path( __FILE__ ) );
define( 'ERIASTUDIO_SLB_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'eriastudio\\SiteLoginBranding\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = ERIASTUDIO_SLB_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		( new \eriastudio\SiteLoginBranding\Plugin() )->register();
	}
);
