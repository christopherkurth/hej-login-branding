<?php
/**
 * Login screen output.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the resolved branding to wp-login.php.
 *
 * Gets its values from Branding and its output from LoginAppearance.
 * Changes only how the screen looks: it uses display hooks only and never
 * touches authentication, redirects, cookies or sessions.
 */
final class LoginScreen {

	/**
	 * Stylesheet handle.
	 */
	private const STYLE_HANDLE = 'hejchris-lb-login';

	/**
	 * Branding resolver.
	 *
	 * @var Branding
	 */
	private Branding $branding;

	/**
	 * Output values derived from the branding.
	 *
	 * @var LoginAppearance
	 */
	private LoginAppearance $appearance;

	/**
	 * Constructor.
	 *
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Branding $branding ) {
		$this->branding   = $branding;
		$this->appearance = new LoginAppearance( $branding );
	}

	/**
	 * Enqueues the login stylesheet and the resolved values as CSS custom properties.
	 *
	 * Does nothing when no styling value is resolved, so the WordPress default
	 * stays. The login message alone needs no stylesheet.
	 *
	 * @return void
	 */
	public function enqueue_styles(): void {
		if ( ! $this->appearance->has_styles() ) {
			return;
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			plugins_url( 'assets/css/login.css', HEJCHRIS_LB_FILE ),
			array(),
			AssetVersion::get( 'assets/css/login.css' )
		);

		// wp_add_inline_style() instead of printing a <style> tag: the values
		// are validated hex colors and URLs only (see LoginAppearance).
		wp_add_inline_style( self::STYLE_HANDLE, $this->appearance->inline_css() );
	}

	/**
	 * Adds one body class per resolved field.
	 *
	 * @param mixed $classes Body classes.
	 * @return mixed
	 */
	public function filter_body_class( $classes ) {
		// Another filter may have returned something unexpected; pass it on
		// untouched instead of breaking the page.
		if ( ! is_array( $classes ) ) {
			return $classes;
		}

		return array_merge( $classes, $this->appearance->body_classes() );
	}

	/**
	 * Registers the login message filter.
	 *
	 * Hooked to login_form_login, which wp-login.php fires only for the
	 * login view, so the message does not appear on other views.
	 *
	 * @return void
	 */
	public function register_login_message(): void {
		add_filter( 'login_message', array( $this, 'filter_login_message' ) );
	}

	/**
	 * Prepends the login message to the existing message.
	 *
	 * @param mixed $message Existing login message HTML.
	 * @return string
	 */
	public function filter_login_message( $message ): string {
		$existing = is_string( $message ) ? $message : '';
		$markup   = $this->appearance->message_markup();

		return null === $markup ? $existing : $markup . $existing;
	}

	/**
	 * Filters the logo link URL.
	 *
	 * @param mixed $url Default logo link URL.
	 * @return string
	 */
	public function filter_header_url( $url ): string {
		$link = $this->branding->get_logo_link();

		if ( '' === $link ) {
			return is_string( $url ) ? $url : '';
		}

		return $link;
	}

	/**
	 * Filters the logo link text.
	 *
	 * The text is escaped here because wp-login.php prints it unescaped.
	 *
	 * @param mixed $text Default logo link text.
	 * @return string
	 */
	public function filter_header_text( $text ): string {
		$name = $this->branding->get_logo_text();

		if ( '' === $name ) {
			return is_string( $text ) ? $text : '';
		}

		return esc_html( $name );
	}
}
