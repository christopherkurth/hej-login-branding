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
 * Order per field: locked network value, site value, then the field's
 * fallback (logo: automatic site logo and network logo by logo_priority;
 * all other fields: network value), then the WordPress default (null).
 *
 * Returned values are raw. Escaping happens at output time.
 */
final class Branding {

	/**
	 * Settings reader.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Memoized resolved values.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $resolved = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings reader.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Returns all fields that resolved to a value.
	 *
	 * The logo is returned as an image URL, colors as hex values and the
	 * message as sanitized HTML. Fields without a value are omitted.
	 *
	 * @return array<string, string>
	 */
	public function get_resolved(): array {
		if ( null === $this->resolved ) {
			$this->resolved = array();

			foreach ( Settings::FIELDS as $field ) {
				$value = $this->resolve( $field );

				if ( null !== $value ) {
					$this->resolved[ $field ] = $value;
				}
			}
		}

		return $this->resolved;
	}

	/**
	 * Returns the logo URL, or null to keep the WordPress default.
	 *
	 * @return string|null
	 */
	public function get_logo_url(): ?string {
		return $this->get_resolved()['logo'] ?? null;
	}

	/**
	 * Returns the login message, or null when none is set.
	 *
	 * @return string|null
	 */
	public function get_message(): ?string {
		return $this->get_resolved()['message'] ?? null;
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
	 * Resolves one field.
	 *
	 * @param string $field Field name.
	 * @return string|null
	 */
	private function resolve( string $field ): ?string {
		$network = $this->settings->get_network();

		if ( is_multisite() && in_array( $field, $network['locked'], true ) ) {
			$value = $this->network_value( $field );

			if ( null !== $value ) {
				return $value;
			}
		}

		$value = $this->site_value( $field );

		if ( null !== $value ) {
			return $value;
		}

		if ( 'logo' === $field ) {
			if ( Settings::PRIORITY_NETWORK_FIRST === $network['logo_priority'] ) {
				return $this->network_value( 'logo' ) ?? $this->auto_logo_url();
			}

			return $this->auto_logo_url() ?? $this->network_value( 'logo' );
		}

		return $this->network_value( $field );
	}

	/**
	 * Returns the site value of a field.
	 *
	 * @param string $field Field name.
	 * @return string|null
	 */
	private function site_value( string $field ): ?string {
		$site = $this->settings->get_site();

		if ( 'logo' === $field ) {
			return $this->attachment_url( $site['logo'] );
		}

		return $this->non_empty( $site[ $field ] ?? '' );
	}

	/**
	 * Returns the network value of a field. Always null without multisite.
	 *
	 * @param string $field Field name.
	 * @return string|null
	 */
	private function network_value( string $field ): ?string {
		if ( ! is_multisite() ) {
			return null;
		}

		$network = $this->settings->get_network();

		if ( 'logo' === $field ) {
			return $this->network_logo_url( $network['logo'], $network['logo_site_id'] );
		}

		return $this->non_empty( $network[ $field ] ?? '' );
	}

	/**
	 * Resolves the network logo from the media library of its site.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @param int $site_id       Site ID of the media library.
	 * @return string|null
	 */
	private function network_logo_url( int $attachment_id, int $site_id ): ?string {
		if ( 0 === $attachment_id || 0 === $site_id || null === get_site( $site_id ) ) {
			return null;
		}

		$switched = false;

		if ( get_current_blog_id() !== $site_id ) {
			switch_to_blog( $site_id );
			$switched = true;
		}

		try {
			return $this->attachment_url( $attachment_id );
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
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

		$logo_url = $this->attachment_url( $logo_id );

		if ( null !== $logo_url ) {
			return $logo_url;
		}

		$icon_url = get_site_icon_url( 512 );

		if ( '' !== $icon_url ) {
			return $icon_url;
		}

		return null;
	}

	/**
	 * Returns the full size URL of an image attachment in the current site.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|null
	 */
	private function attachment_url( int $attachment_id ): ?string {
		if ( 0 >= $attachment_id ) {
			return null;
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'full' );

		return is_string( $url ) && '' !== $url ? $url : null;
	}

	/**
	 * Returns the value, or null when it is empty.
	 *
	 * @param mixed $value Value.
	 * @return string|null
	 */
	private function non_empty( $value ): ?string {
		return is_string( $value ) && '' !== $value ? $value : null;
	}
}
