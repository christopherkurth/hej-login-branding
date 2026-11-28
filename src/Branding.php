<?php
/**
 * Central resolution of branded values.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves every branded value through the fallback chain.
 *
 * Returned values are raw. Escaping happens at output time.
 */
final class Branding {

	/**
	 * Returns the logo URL, or null to keep the WordPress default.
	 *
	 * @return string|null
	 */
	public function get_logo_url(): ?string {
		return $this->auto_logo_url();
	}

	/**
	 * Returns the URL the logo links to.
	 *
	 * @return string
	 */
	public function get_logo_link(): string {
		return home_url( '/' );
	}

	/**
	 * Returns the text of the logo link.
	 *
	 * @return string
	 */
	public function get_logo_text(): string {
		return (string) get_bloginfo( 'name' );
	}

	/**
	 * Resolves the logo from the site's custom logo, then its site icon.
	 *
	 * @return string|null
	 */
	private function auto_logo_url(): ?string {
		$logo_id = (int) get_theme_mod( 'custom_logo' );

		if ( 0 === $logo_id ) {
			$logo_id = (int) get_option( 'site_logo' );
		}

		if ( 0 < $logo_id ) {
			$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );

			if ( is_string( $logo_url ) && '' !== $logo_url ) {
				return $logo_url;
			}
		}

		$icon_url = get_site_icon_url( 512 );

		if ( '' !== $icon_url ) {
			return $icon_url;
		}

		return null;
	}
}
