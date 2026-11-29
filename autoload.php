<?php
/**
 * Class autoloader.
 *
 * Registers only the PSR-4 autoloader for src/. Registers no hooks and
 * defines no constants, so it can be loaded by uninstall.php as well.
 *
 * @package eriastudio\SiteLoginBranding
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'eriastudio\\SiteLoginBranding\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = __DIR__ . '/src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);
