<?php
/**
 * PHPUnit bootstrap.
 *
 * Loads no WordPress. The tested classes have no WordPress dependencies;
 * ABSPATH is defined only so their direct-access guards do not exit.
 *
 * @package eriastudio\SiteLoginBranding
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Stands in for the WordPress core constant in tests only.
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
