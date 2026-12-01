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
		add_action( 'init', array( $this, 'load_textdomain' ) );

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
			add_action( 'wp_ajax_' . SettingsPage::PREVIEW_ACTION, array( $settings_page, 'handle_preview' ) );
			add_action( 'wp_ajax_' . SettingsPage::DOCUMENT_ACTION, array( $settings_page, 'handle_document' ) );

			if ( is_multisite() ) {
				$network_page = new NetworkSettingsPage( $settings );

				add_action( 'network_admin_menu', array( $network_page, 'register_menu' ) );
				add_action( 'admin_init', array( $network_page, 'register_fields' ) );
				add_action( 'admin_enqueue_scripts', array( $network_page, 'enqueue_assets' ) );
				add_action( 'network_admin_edit_' . NetworkSettingsPage::EDIT_ACTION, array( $network_page, 'handle_save' ) );
				add_action( 'wp_ajax_' . NetworkSettingsPage::PREVIEW_ACTION, array( $network_page, 'handle_preview' ) );
				add_action( 'wp_ajax_' . NetworkSettingsPage::DOCUMENT_ACTION, array( $network_page, 'handle_document' ) );
			}
		}
	}

	/**
	 * Loads the translations from the plugin's languages folder.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		// Kept on purpose: copies installed from GitHub get no WordPress.org language packs and need the bundled files in languages/.
		load_plugin_textdomain(
			'site-login-branding',
			false,
			dirname( plugin_basename( ERIASTUDIO_SLB_FILE ) ) . '/languages'
		);
	}
}
