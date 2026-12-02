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
 * The single place where this order is implemented. Settings delivers the
 * validated stored values; LoginAppearance turns the result into output for
 * wp-login.php and the preview; ContrastCheck checks it; the settings pages
 * use is_locked() and resolve_inherited() to show what a site inherits.
 *
 * With $site_context = false only network values count. The network
 * settings page and its preview use this, because they show the network
 * defaults on their own, without the values of the site that hosts the
 * network admin.
 *
 * Returned values are raw. Escaping happens at output time.
 */
final class Branding {

	/**
	 * Source: value from the network settings.
	 */
	public const SOURCE_NETWORK = 'network';

	/**
	 * Source: value detected automatically from the site.
	 */
	public const SOURCE_SITE_AUTO = 'site_auto';

	/**
	 * Source: no value, the WordPress default applies.
	 */
	public const SOURCE_DEFAULT = 'default';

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
	 * Whether site values and the automatic site logo are used.
	 *
	 * @var bool
	 */
	private bool $site_context;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings     Settings reader.
	 * @param bool     $site_context Whether site values and the automatic site logo
	 *                               are used. False resolves network values only.
	 */
	public function __construct( Settings $settings, bool $site_context = true ) {
		$this->settings     = $settings;
		$this->site_context = $site_context;
	}

	/**
	 * Returns all fields that resolved to a value.
	 *
	 * The logo is returned as an image URL, colors as hex values and the
	 * message as sanitized HTML. Fields without a value are omitted.
	 *
	 * Memoized: wp-login.php asks several times per request (styles, body
	 * classes, message), and the logo lookup may switch sites.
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
	 * Core links the logo to https://wordpress.org/ (wp-login.php,
	 * login_header()). The branded screen links to the front page of the
	 * site itself; home_url(), not get_site_url(), because it is a
	 * user-facing link.
	 *
	 * @return string
	 */
	public function get_logo_link(): string {
		return home_url( '/' );
	}

	/**
	 * Returns the text of the logo link.
	 *
	 * Replaces core's "Powered by WordPress" (wp-login.php, login_header()),
	 * so the hidden link text names the site the logo links to.
	 *
	 * @return string
	 */
	public function get_logo_text(): string {
		return (string) get_bloginfo( 'name' );
	}

	/**
	 * Whether the network enforces a field.
	 *
	 * A field counts as locked only when the network also provides a value,
	 * matching the first step of the resolution order.
	 *
	 * @param string $field Field name.
	 * @return bool
	 */
	public function is_locked( string $field ): bool {
		if ( ! is_multisite() || ! in_array( $field, $this->settings->get_network()['locked'], true ) ) {
			return false;
		}

		return null !== $this->network_value( $field );
	}

	/**
	 * Returns the value that applies when the site leaves a field empty, with its source.
	 *
	 * For a locked field this is the enforced network value.
	 *
	 * @param string $field Field name.
	 * @return array{value: string|null, source: string}
	 */
	public function resolve_inherited( string $field ): array {
		if ( 'logo' !== $field || $this->is_locked( $field ) ) {
			return $this->sourced( $this->network_value( $field ), self::SOURCE_NETWORK );
		}

		if ( Settings::PRIORITY_NETWORK_FIRST === $this->settings->get_network()['logo_priority'] ) {
			$network = $this->network_value( 'logo' );

			return null !== $network
				? $this->sourced( $network, self::SOURCE_NETWORK )
				: $this->sourced( $this->auto_logo_url(), self::SOURCE_SITE_AUTO );
		}

		$auto = $this->auto_logo_url();

		return null !== $auto
			? $this->sourced( $auto, self::SOURCE_SITE_AUTO )
			: $this->sourced( $this->network_value( 'logo' ), self::SOURCE_NETWORK );
	}

	/**
	 * Pairs a value with its source, falling back to the WordPress default.
	 *
	 * @param string|null $value  Value.
	 * @param string      $source Source of the value.
	 * @return array{value: string|null, source: string}
	 */
	private function sourced( ?string $value, string $source ): array {
		if ( null === $value ) {
			return array(
				'value'  => null,
				'source' => self::SOURCE_DEFAULT,
			);
		}

		return array(
			'value'  => $value,
			'source' => $source,
		);
	}

	/**
	 * Resolves one field.
	 *
	 * @param string $field Field name.
	 * @return string|null
	 */
	private function resolve( string $field ): ?string {
		$network = $this->settings->get_network();

		// 1. Locked network value. A lock without a value falls through:
		// saving already refuses such locks, this guards the read side.
		if ( is_multisite() && in_array( $field, $network['locked'], true ) ) {
			$value = $this->network_value( $field );

			if ( null !== $value ) {
				return $value;
			}
		}

		// 2. Value set on the site itself.
		$value = $this->site_value( $field );

		if ( null !== $value ) {
			return $value;
		}

		// 3. Logo only: the network decides whether the automatic site logo
		// or the network logo comes first. Each one is the fallback of the other.
		if ( 'logo' === $field ) {
			if ( Settings::PRIORITY_NETWORK_FIRST === $network['logo_priority'] ) {
				return $this->network_value( 'logo' ) ?? $this->auto_logo_url();
			}

			return $this->auto_logo_url() ?? $this->network_value( 'logo' );
		}

		// 3. All other fields: network value. 4. Null keeps the WordPress default.
		return $this->network_value( $field );
	}

	/**
	 * Returns the site value of a field. Always null without site context.
	 *
	 * @param string $field Field name.
	 * @return string|null
	 */
	private function site_value( string $field ): ?string {
		if ( ! $this->site_context ) {
			return null;
		}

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
		// get_site(): the media library's site may have been deleted since the
		// logo was chosen; never switch to a site that no longer exists.
		if ( 0 === $attachment_id || 0 === $site_id || null === get_site( $site_id ) ) {
			return null;
		}

		return SiteContext::run(
			$site_id,
			function () use ( $attachment_id ): ?string {
				return $this->attachment_url( $attachment_id );
			}
		);
	}

	/**
	 * Resolves the logo from the site's custom logo, then its site icon.
	 *
	 * The custom logo also covers the site_logo option of block themes:
	 * core filters theme_mod_custom_logo to return site_logo when it is set
	 * (wp-includes/blocks/site-logo.php, _override_custom_logo_theme_mod()).
	 * That is the "custom logo → site_logo" step of the resolution order.
	 *
	 * Always null without site context.
	 *
	 * @return string|null
	 */
	private function auto_logo_url(): ?string {
		if ( ! $this->site_context ) {
			return null;
		}

		$logo_id = (int) get_theme_mod( 'custom_logo' );

		$logo_url = $this->attachment_url( $logo_id );

		if ( null !== $logo_url ) {
			return $logo_url;
		}

		// 512 is the size core crops the site icon to, so this is the
		// largest available version.
		$icon_url = get_site_icon_url( 512 );

		if ( '' !== $icon_url ) {
			return $icon_url;
		}

		return null;
	}

	/**
	 * Returns the full size URL of an image attachment in the current site.
	 *
	 * Attachments that are not images count as not set: a stored ID can point
	 * to a PDF or to an attachment that was replaced since, which must not end
	 * up as a CSS background image.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|null
	 */
	private function attachment_url( int $attachment_id ): ?string {
		if ( 0 >= $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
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
