<?php
/**
 * Plugin bootstrap.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components into WordPress hooks.
 *
 * The only place that creates objects and registers hooks. One Settings
 * instance feeds one Branding resolver, which LoginScreen (wp-login.php)
 * and SettingsPage (site admin) share, so both see the same resolved values.
 * NetworkSettingsPage exists only on multisite, because single sites have
 * no network layer.
 */
final class Plugin {

	/**
	 * Registers all hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Before Settings exists: it caches what it reads, so stored data
		// must already be at the current version.
		( new Migration( new WordPressOptionStore() ) )->run();

		$settings     = new Settings();
		$branding     = new Branding( $settings );
		$login_screen = new LoginScreen( $branding );

		add_action( 'login_enqueue_scripts', array( $login_screen, 'enqueue_styles' ) );
		add_filter( 'login_headerurl', array( $login_screen, 'filter_header_url' ) );
		add_filter( 'login_headertext', array( $login_screen, 'filter_header_text' ) );
		add_filter( 'login_body_class', array( $login_screen, 'filter_body_class' ) );
		add_action( 'login_form_login', array( $login_screen, 'register_login_message' ) );

		// is_admin() is also true for wp-admin/admin-ajax.php, so the wp_ajax_*
		// preview endpoints registered in this block are reachable.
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
				// Fired by wp-admin/network/edit.php for ?action={EDIT_ACTION}.
				add_action( 'network_admin_edit_' . NetworkSettingsPage::EDIT_ACTION, array( $network_page, 'handle_save' ) );
				// Registered outside any network admin check: admin-ajax.php runs in
				// the context of a site, never in the network admin.
				add_action( 'wp_ajax_' . NetworkSettingsPage::PREVIEW_ACTION, array( $network_page, 'handle_preview' ) );
				add_action( 'wp_ajax_' . NetworkSettingsPage::DOCUMENT_ACTION, array( $network_page, 'handle_document' ) );
			}
		}
	}
}
