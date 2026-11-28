<?php
/**
 * Login screen output.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the resolved branding to wp-login.php.
 */
final class LoginScreen {

	/**
	 * Stylesheet handle.
	 */
	private const STYLE_HANDLE = 'eriastudio-slb-login';

	/**
	 * Branding resolver.
	 *
	 * @var Branding
	 */
	private Branding $branding;

	/**
	 * Constructor.
	 *
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Branding $branding ) {
		$this->branding = $branding;
	}

	/**
	 * Enqueues the login stylesheet and the logo as inline CSS.
	 *
	 * Does nothing when no logo is available, so the WordPress default stays.
	 *
	 * @return void
	 */
	public function enqueue_styles(): void {
		$logo_url = $this->branding->get_logo_url();

		if ( null === $logo_url ) {
			return;
		}

		$css_url = esc_url_raw( $logo_url );

		if ( '' === $css_url ) {
			return;
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			plugins_url( 'assets/css/login.css', ERIASTUDIO_SLB_FILE ),
			array(),
			ERIASTUDIO_SLB_VERSION
		);

		wp_add_inline_style(
			self::STYLE_HANDLE,
			sprintf( '.login h1 a { background-image: url("%s"); }', $css_url )
		);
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
