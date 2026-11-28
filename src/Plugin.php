<?php
/**
 * Plugin bootstrap.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components into WordPress hooks.
 */
final class Plugin {

	/**
	 * Registers all hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$settings     = new Settings();
		$branding     = new Branding( $settings );
		$login_screen = new LoginScreen( $branding );

		add_action( 'login_enqueue_scripts', array( $login_screen, 'enqueue_styles' ) );
		add_filter( 'login_headerurl', array( $login_screen, 'filter_header_url' ) );
		add_filter( 'login_headertext', array( $login_screen, 'filter_header_text' ) );
		add_filter( 'login_body_class', array( $login_screen, 'filter_body_class' ) );
		add_action( 'login_form_login', array( $login_screen, 'register_login_message' ) );

		if ( is_admin() ) {
			$settings_page = new SettingsPage( $settings, $branding );

			add_action( 'admin_menu', array( $settings_page, 'register_menu' ) );
			add_action( 'admin_init', array( $settings_page, 'register_settings' ) );
			add_action( 'admin_enqueue_scripts', array( $settings_page, 'enqueue_assets' ) );
		}
	}
}
