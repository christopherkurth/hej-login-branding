<?php
/**
 * Shared rendering of the branding input fields.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the input controls used by the site and network settings screens.
 */
final class FieldRenderer {

	/**
	 * Script and style handle.
	 */
	private const ASSET_HANDLE = 'eriastudio-slb-admin';

	/**
	 * Option name used as prefix for the form field names.
	 *
	 * @var string
	 */
	private string $option_name;

	/**
	 * Constructor.
	 *
	 * @param string $option_name Option name used as prefix for the form field names.
	 */
	public function __construct( string $option_name ) {
		$this->option_name = $option_name;
	}

	/**
	 * Returns the labels of all branded fields.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return array(
			'logo'             => __( 'Logo', 'site-login-branding' ),
			'background_color' => __( 'Background color', 'site-login-branding' ),
			'text_color'       => __( 'Text color', 'site-login-branding' ),
			'link_color'       => __( 'Link color', 'site-login-branding' ),
			'accent_color'     => __( 'Accent color', 'site-login-branding' ),
			'box_background'   => __( 'Box background', 'site-login-branding' ),
			'message'          => __( 'Welcome message', 'site-login-branding' ),
		);
	}

	/**
	 * Enqueues the assets of the settings screens.
	 *
	 * Callers decide on which page this runs.
	 *
	 * @param string $preview_action AJAX action of the preview endpoint.
	 * @param string $preview_nonce  Nonce of the preview endpoint.
	 * @return void
	 */
	public function enqueue_assets( string $preview_action, string $preview_nonce ): void {
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			self::ASSET_HANDLE,
			plugins_url( 'assets/css/admin.css', ERIASTUDIO_SLB_FILE ),
			array( 'wp-color-picker' ),
			ERIASTUDIO_SLB_VERSION
		);

		wp_enqueue_script(
			self::ASSET_HANDLE,
			plugins_url( 'assets/js/admin.js', ERIASTUDIO_SLB_FILE ),
			array( 'jquery', 'wp-color-picker' ),
			ERIASTUDIO_SLB_VERSION,
			true
		);

		wp_localize_script(
			self::ASSET_HANDLE,
			'eriastudioSlbAdmin',
			array(
				'frameTitle'  => __( 'Select logo', 'site-login-branding' ),
				'frameButton' => __( 'Use as logo', 'site-login-branding' ),
				'preview'     => array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'action'       => $preview_action,
					'nonce'        => $preview_nonce,
					'option'       => $this->option_name,
					'variablesId'  => Preview::VARIABLES_ID,
					'messageClass' => LoginAppearance::PREFIX . '-message',
				),
			)
		);
	}

	/**
	 * Renders the logo picker.
	 *
	 * @param int         $attachment_id Stored attachment ID.
	 * @param string|null $preview_url   Preview image URL.
	 * @param bool        $disabled      Whether the control is disabled.
	 * @return void
	 */
	public function render_logo_control( int $attachment_id, ?string $preview_url, bool $disabled ): void {
		echo '<div class="eriastudio-slb-logo">';

		if ( ! $disabled ) {
			printf(
				'<input type="hidden" class="eriastudio-slb-logo-id" name="%s" value="%s" />',
				esc_attr( $this->field_name( 'logo' ) ),
				esc_attr( 0 < $attachment_id ? (string) $attachment_id : '' )
			);
		}

		echo '<div class="eriastudio-slb-logo-preview">';

		if ( null !== $preview_url ) {
			echo '<img src="' . esc_url( $preview_url ) . '" alt="" />';
		}

		echo '</div>';

		printf(
			'<button type="button" class="button eriastudio-slb-logo-select"%s>%s</button> ',
			disabled( $disabled, true, false ),
			esc_html__( 'Select logo', 'site-login-branding' )
		);

		printf(
			'<button type="button" class="button-link button-link-delete eriastudio-slb-logo-remove"%s%s>%s</button>',
			disabled( $disabled, true, false ),
			( $disabled || null === $preview_url ) ? ' hidden' : '',
			esc_html__( 'Remove', 'site-login-branding' )
		);

		echo '</div>';
	}

	/**
	 * Renders a color input.
	 *
	 * @param string $field    Field name.
	 * @param string $value    Current hex value.
	 * @param bool   $disabled Whether the control is disabled.
	 * @return void
	 */
	public function render_color_control( string $field, string $value, bool $disabled ): void {
		printf(
			'<input type="text" id="%s" name="%s" value="%s" class="%s" maxlength="7"%s />',
			esc_attr( $this->field_id( $field ) ),
			esc_attr( $this->field_name( $field ) ),
			esc_attr( $value ),
			esc_attr( $disabled ? 'eriastudio-slb-color-locked' : 'eriastudio-slb-color' ),
			disabled( $disabled, true, false )
		);

		if ( $disabled ) {
			$this->render_swatch( $value );
		}
	}

	/**
	 * Renders the message textarea with the allowed tags.
	 *
	 * @param string $value    Current message.
	 * @param bool   $disabled Whether the control is disabled.
	 * @return void
	 */
	public function render_message_control( string $value, bool $disabled ): void {
		printf(
			'<textarea id="%s" name="%s" rows="4" class="large-text"%s>%s</textarea>',
			esc_attr( $this->field_id( 'message' ) ),
			esc_attr( $this->field_name( 'message' ) ),
			disabled( $disabled, true, false ),
			esc_textarea( $value )
		);

		$tags = array();

		foreach ( Settings::allowed_message_html() as $tag => $attributes ) {
			$tags[] = '<' . trim( $tag . ' ' . implode( ' ', array_keys( $attributes ) ) ) . '>';
		}

		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %s: comma-separated list of allowed HTML tags. */
				__( 'Allowed HTML: %s', 'site-login-branding' ),
				implode( ', ', $tags )
			)
		) . '</p>';
	}

	/**
	 * Renders a color swatch. The color is applied by the admin script.
	 *
	 * @param string $color Hex color.
	 * @return void
	 */
	public function render_swatch( string $color ): void {
		$hex = sanitize_hex_color( $color );

		if ( ! is_string( $hex ) || '' === $hex ) {
			return;
		}

		echo '<span class="eriastudio-slb-swatch" data-color="' . esc_attr( $hex ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Returns the preview URL of a logo attachment.
	 *
	 * With a site ID, the attachment is looked up in that site's media library.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @param int $site_id       Site ID of the media library, 0 for the current site.
	 * @return string|null
	 */
	public function logo_preview_url( int $attachment_id, int $site_id = 0 ): ?string {
		if ( 0 >= $attachment_id ) {
			return null;
		}

		if ( is_multisite() && 0 < $site_id && null === get_site( $site_id ) ) {
			return null;
		}

		return SiteContext::run(
			$site_id,
			static function () use ( $attachment_id ): ?string {
				if ( ! wp_attachment_is_image( $attachment_id ) ) {
					return null;
				}

				$url = wp_get_attachment_image_url( $attachment_id, 'medium' );

				return is_string( $url ) && '' !== $url ? $url : null;
			}
		);
	}

	/**
	 * Returns the HTML ID of a field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	public function field_id( string $field ): string {
		return 'eriastudio-slb-' . str_replace( '_', '-', $field );
	}

	/**
	 * Returns the form name of a field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	public function field_name( string $field ): string {
		return $this->option_name . '[' . $field . ']';
	}
}
