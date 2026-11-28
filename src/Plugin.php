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
		$login_screen = new LoginScreen( new Branding( new Settings() ) );

		add_action( 'login_enqueue_scripts', array( $login_screen, 'enqueue_styles' ) );
		add_filter( 'login_headerurl', array( $login_screen, 'filter_header_url' ) );
		add_filter( 'login_headertext', array( $login_screen, 'filter_header_text' ) );
		add_filter( 'login_body_class', array( $login_screen, 'filter_body_class' ) );
		add_action( 'login_form_login', array( $login_screen, 'register_login_message' ) );
	}
}
