<?php
/**
 * Test data for the screenshots, run by the blueprint with `wp eval-file`.
 *
 * Not part of the plugin. Mirrors the demo blueprint
 * (.wordpress-org/blueprints/blueprint.json) and adds a logo per layer and an
 * own dark box background on /demo/, so the site settings show own,
 * inherited and locked values side by side.
 *
 * @package HejChris\LoginBranding
 */

// Media functions are not loaded by WP-CLI's eval-file.
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * Imports a logo into the media library of the current site.
 *
 * The file is copied first: media_handle_sideload() moves its source, and the
 * source is the mounted folder in the repository.
 *
 * @param string $name File name in this folder.
 * @return int Attachment ID.
 */
function hejchris_lb_screenshots_import_logo( string $name ): int {
	$tmp = wp_tempnam( $name );
	copy( __DIR__ . '/' . $name, $tmp );

	$id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		0,
		'Demo logo'
	);

	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}

	return (int) $id;
}

/**
 * Writes the network and site settings for the screenshots.
 */
function hejchris_lb_screenshots_setup(): void {
	$main_site = get_main_site_id();
	$demo_site = get_id_from_blogname( 'demo' );

	if ( ! $demo_site ) {
		WP_CLI::error( 'Site /demo/ is missing.' );
	}

	// admin_email_lifespan: keeps WordPress from asking to confirm the admin
	// email on the first login. show_avatars: the toolbar would load a Gravatar
	// from outside, which the screenshot script blocks to stay reproducible.
	foreach ( array( $main_site, $demo_site ) as $site ) {
		switch_to_blog( $site );
		update_option( 'admin_email_lifespan', PHP_INT_MAX );
		update_option( 'show_avatars', 0 );
		restore_current_blog();
	}

	// Matches the logo instead of Playground's "My WordPress Website" in the
	// toolbar and the "Go to" link.
	update_site_option( 'site_name', 'Demo Network' );

	switch_to_blog( $main_site );
	update_option( 'blogname', 'Demo Network' );
	$network_logo = hejchris_lb_screenshots_import_logo( 'demo-logo-network.png' );
	restore_current_blog();

	update_site_option(
		'hejchris_lb_network_settings',
		array(
			'logo'             => $network_logo,
			'logo_site_id'     => $main_site,
			'background_color' => '#0e0e0e',
			'text_color'       => '#ffffff',
			'link_color'       => '#cef453',
			'accent_color'     => '#cef453',
			'box_background'   => '#1c1c1c',
			'message'          => 'Welcome to the demo network.',
			'locked'           => array( 'accent_color' ),
		)
	);

	switch_to_blog( $demo_site );
	update_option(
		'hejchris_lb_settings',
		array(
			'logo'             => hejchris_lb_screenshots_import_logo( 'demo-logo-site.png' ),
			'background_color' => '#cef453',
			'text_color'       => '#0e0e0e',
			'link_color'       => '#0e0e0e',
			'box_background'   => '#2a2a2a',
			'message'          => 'This site overrides the page colors. The accent color stays locked by the network.',
		)
	);
	restore_current_blog();
}

hejchris_lb_screenshots_setup();

WP_CLI::success( 'Screenshot data ready.' );
