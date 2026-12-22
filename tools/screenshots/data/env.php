<?php
/**
 * Must-use plugin for the screenshot environment only. Not part of the plugin.
 *
 * Keeps notices about the throwaway Playground instance out of the images.
 * It only switches off core update checks and nags; it never changes the
 * markup or CSS of HEJ Login Branding.
 *
 * @package HejChris\LoginBranding
 */

// No update checks: they would reach out to WordPress.org and show
// "update available" nags that change from run to run.
add_filter( 'pre_site_transient_update_core', '__return_null' );
add_filter( 'pre_site_transient_update_plugins', '__return_null' );
add_filter( 'pre_site_transient_update_themes', '__return_null' );
add_filter( 'automatic_updater_disabled', '__return_true' );

add_action(
	'admin_init',
	static function () {
		remove_action( 'admin_notices', 'update_nag', 3 );
		remove_action( 'network_admin_notices', 'update_nag', 3 );
		remove_action( 'admin_notices', 'maintenance_nag', 10 );
		remove_action( 'network_admin_notices', 'maintenance_nag', 10 );
	}
);
