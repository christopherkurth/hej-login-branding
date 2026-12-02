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

		// Not ours: return silently so the next registered autoloader can try.
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = __DIR__ . '/src/' . str_replace( '\\', '/', $relative ) . '.php';

		// The path is built from our own namespace prefix and src/ only, so no
		// arbitrary file can be included. A missing file is skipped instead of
		// failing, leaving the "class not found" error to PHP at the call site.
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);
