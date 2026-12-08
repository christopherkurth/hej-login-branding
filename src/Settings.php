<?php
/**
 * Reading of stored settings.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the site and network settings with fixed defaults.
 *
 * Stored data is never trusted: every value is validated on read.
 * The same validation runs on save (SettingsPage::sanitize(),
 * NetworkSettingsPage::handle_save()) and for preview input (with_site(),
 * with_network()), so there is exactly one definition of a valid value.
 * Branding reads its values only through this class.
 *
 * @phpstan-type SiteSettings array{
 *     logo: int,
 *     background_color: string,
 *     text_color: string,
 *     link_color: string,
 *     accent_color: string,
 *     box_background: string,
 *     box_text_color: string,
 *     message: string
 * }
 * @phpstan-type NetworkSettings array{
 *     logo: int,
 *     background_color: string,
 *     text_color: string,
 *     link_color: string,
 *     accent_color: string,
 *     box_background: string,
 *     box_text_color: string,
 *     message: string,
 *     logo_site_id: int,
 *     locked: list<string>,
 *     logo_priority: string
 * }
 */
final class Settings {

	/**
	 * Site option name.
	 */
	public const SITE_OPTION = 'hejchris_lb_settings';

	/**
	 * Network option name.
	 */
	public const NETWORK_OPTION = 'hejchris_lb_network_settings';

	/**
	 * All branded fields.
	 */
	public const FIELDS = array( 'logo', 'background_color', 'text_color', 'link_color', 'accent_color', 'box_background', 'box_text_color', 'message' );

	/**
	 * Fields that hold a hex color.
	 */
	public const COLOR_FIELDS = array( 'background_color', 'text_color', 'link_color', 'accent_color', 'box_background', 'box_text_color' );

	/**
	 * Logo priority: automatic site logo before the network logo.
	 */
	public const PRIORITY_SITE_FIRST = 'site_first';

	/**
	 * Logo priority: network logo before the automatic site logo.
	 */
	public const PRIORITY_NETWORK_FIRST = 'network_first';

	/**
	 * Cached site settings.
	 *
	 * @var SiteSettings|null
	 */
	private ?array $site = null;

	/**
	 * Cached network settings.
	 *
	 * @var NetworkSettings|null
	 */
	private ?array $network = null;

	/**
	 * Returns the HTML allowed in the login message.
	 *
	 * Deliberately minimal: emphasis and links only. wp_kses() also checks
	 * href against wp_allowed_protocols(), so javascript: URLs are removed.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_message_html(): array {
		return array(
			'strong' => array(),
			'em'     => array(),
			'a'      => array( 'href' => true ),
		);
	}

	/**
	 * Returns the validated site settings.
	 *
	 * @return SiteSettings
	 */
	public function get_site(): array {
		if ( null === $this->site ) {
			$stored     = get_option( self::SITE_OPTION, array() );
			$this->site = $this->sanitize_fields( is_array( $stored ) ? $stored : array() );
		}

		return $this->site;
	}

	/**
	 * Returns the validated network settings.
	 *
	 * Without multisite there is no network layer, so the defaults
	 * (no values, no locks) are returned.
	 *
	 * @return NetworkSettings
	 */
	public function get_network(): array {
		if ( null !== $this->network ) {
			return $this->network;
		}

		$stored = array();

		if ( is_multisite() ) {
			$option = get_site_option( self::NETWORK_OPTION, array() );
			$stored = is_array( $option ) ? $option : array();
		}

		$this->network = $this->normalize_network( $stored );

		return $this->network;
	}

	/**
	 * Returns a copy that uses the given site values instead of the stored ones.
	 *
	 * Used for the preview of unsaved form values. Nothing is stored.
	 * A clone instead of changing $this: the shared instance also serves
	 * the settings page in the same request and must keep the stored values.
	 *
	 * @param array<mixed> $input Raw site values.
	 * @return self
	 */
	public function with_site( array $input ): self {
		$copy       = clone $this;
		$copy->site = $this->sanitize_fields( $input );

		return $copy;
	}

	/**
	 * Returns a copy that uses the given network values instead of the stored ones.
	 *
	 * Used for the preview of unsaved form values. Nothing is stored.
	 *
	 * @param array<mixed> $input Raw network values.
	 * @return self
	 */
	public function with_network( array $input ): self {
		$copy          = clone $this;
		$copy->network = $this->normalize_network( $input );

		return $copy;
	}

	/**
	 * Validates a stored or submitted network settings array.
	 *
	 * @param array<mixed> $stored Raw network settings.
	 * @return NetworkSettings
	 */
	public function normalize_network( array $stored ): array {
		$fields = $this->sanitize_fields( $stored );

		$site_id = isset( $stored['logo_site_id'] ) ? absint( $stored['logo_site_id'] ) : 0;

		// No site stored (never saved): the network logo is picked from the
		// main site's media library, as the network settings page says.
		if ( 0 === $site_id && is_multisite() ) {
			$site_id = get_main_site_id();
		}

		// Only known field names, each once. Whether a lock has a value is not
		// checked here; Branding::is_locked() decides that when resolving.
		$locked = array();

		if ( isset( $stored['locked'] ) && is_array( $stored['locked'] ) ) {
			foreach ( $stored['locked'] as $field ) {
				if ( is_string( $field ) && in_array( $field, self::FIELDS, true ) && ! in_array( $field, $locked, true ) ) {
					$locked[] = $field;
				}
			}
		}

		$priority = self::PRIORITY_SITE_FIRST;

		if ( isset( $stored['logo_priority'] ) && self::PRIORITY_NETWORK_FIRST === $stored['logo_priority'] ) {
			$priority = self::PRIORITY_NETWORK_FIRST;
		}

		return $fields + array(
			'logo_site_id'  => $site_id,
			'locked'        => $locked,
			'logo_priority' => $priority,
		);
	}

	/**
	 * Validates the branded fields of a stored or submitted settings array.
	 *
	 * Single validation for reading and saving. Acts as the field whitelist:
	 * the result is built from fixed keys, so unknown keys in the input are
	 * never carried over.
	 *
	 * @param array<mixed> $stored Raw stored settings.
	 * @return SiteSettings
	 */
	public function sanitize_fields( array $stored ): array {
		$fields = array(
			'logo'             => isset( $stored['logo'] ) && is_scalar( $stored['logo'] ) ? absint( $stored['logo'] ) : 0,
			'background_color' => '',
			'text_color'       => '',
			'link_color'       => '',
			'accent_color'     => '',
			'box_background'   => '',
			'box_text_color'   => '',
			'message'          => '',
		);

		// sanitize_hex_color() returns null for anything that is not #rgb or
		// #rrggbb; the cast stores that as empty, i.e. "not set".
		foreach ( self::COLOR_FIELDS as $field ) {
			if ( isset( $stored[ $field ] ) && is_string( $stored[ $field ] ) ) {
				$fields[ $field ] = (string) sanitize_hex_color( $stored[ $field ] );
			}
		}

		if ( isset( $stored['message'] ) && is_string( $stored['message'] ) ) {
			$fields['message'] = trim( wp_kses( $stored['message'], self::allowed_message_html() ) );
		}

		return $fields;
	}
}
