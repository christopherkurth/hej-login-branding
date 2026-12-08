<?php
/**
 * Shared rendering of the branding input fields.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the input controls used by the site and network settings screens.
 *
 * One instance per screen, parameterized by the option name that prefixes
 * the form field names. SettingsPage and NetworkSettingsPage share the
 * labels, groups, controls and assets defined here, so both screens look and
 * behave the same. Escapes all output itself; callers pass raw values.
 */
final class FieldRenderer {

	/**
	 * Script and style handle.
	 */
	private const ASSET_HANDLE = 'hejchris-lb-admin';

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
			'logo'             => __( 'Logo', 'hej-login-branding' ),
			'background_color' => __( 'Background color', 'hej-login-branding' ),
			'text_color'       => __( 'Text color', 'hej-login-branding' ),
			'link_color'       => __( 'Link color', 'hej-login-branding' ),
			'accent_color'     => __( 'Accent color', 'hej-login-branding' ),
			'box_background'   => __( 'Box background', 'hej-login-branding' ),
			'box_text_color'   => __( 'Form text color', 'hej-login-branding' ),
			'message'          => __( 'Welcome message', 'hej-login-branding' ),
		);
	}

	/**
	 * Returns the field groups shown as sections on both settings screens.
	 *
	 * Every branded field belongs to exactly one group. The order of the
	 * groups and fields is the order on the screen.
	 *
	 * @return array<string, array{title: string, description: string, fields: list<string>}>
	 */
	public static function groups(): array {
		return array(
			'logo'    => array(
				'title'       => __( 'Logo', 'hej-login-branding' ),
				'description' => __( 'The image above the login form.', 'hej-login-branding' ),
				'fields'      => array( 'logo' ),
			),
			'page'    => array(
				'title'       => __( 'Page', 'hej-login-branding' ),
				'description' => __( 'The background of the login screen and the text and links around the form.', 'hej-login-branding' ),
				'fields'      => array( 'background_color', 'text_color', 'link_color' ),
			),
			'box'     => array(
				'title'       => __( 'Form & notices', 'hej-login-branding' ),
				'description' => __( 'The background and text of the login form and the notices. Without a form text color, black or white is chosen to match the box background. Label and border colors are derived automatically.', 'hej-login-branding' ),
				'fields'      => array( 'box_background', 'box_text_color' ),
			),
			'accent'  => array(
				'title'       => __( 'Accent', 'hej-login-branding' ),
				'description' => __( 'The login button, the focus ring of the input fields and the left border of the welcome message and info notices.', 'hej-login-branding' ),
				'fields'      => array( 'accent_color' ),
			),
			'message' => array(
				'title'       => __( 'Welcome message', 'hej-login-branding' ),
				'description' => __( 'A short text shown above the login form.', 'hej-login-branding' ),
				'fields'      => array( 'message' ),
			),
		);
	}

	/**
	 * Returns a section callback that prints a group description.
	 *
	 * @param string $description Group description.
	 * @return \Closure
	 */
	public static function section_callback( string $description ): \Closure {
		return static function () use ( $description ): void {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		};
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
			plugins_url( 'assets/css/admin.css', HEJCHRIS_LB_FILE ),
			array( 'wp-color-picker' ),
			HEJCHRIS_LB_VERSION
		);

		wp_enqueue_script(
			self::ASSET_HANDLE,
			plugins_url( 'assets/js/admin.js', HEJCHRIS_LB_FILE ),
			array( 'jquery', 'wp-color-picker' ),
			HEJCHRIS_LB_VERSION,
			true
		);

		// Hands translated strings, the endpoint and its nonce to admin.js.
		// The nonce lets the preview endpoints reject requests that do not
		// come from this screen.
		wp_localize_script(
			self::ASSET_HANDLE,
			'hejchrisLbAdmin',
			array(
				'frameTitle'  => __( 'Select logo', 'hej-login-branding' ),
				'frameButton' => __( 'Use as logo', 'hej-login-branding' ),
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
		echo '<div class="hejchris-lb-logo">';

		// A locked control submits no value at all. SettingsPage::sanitize()
		// still enforces the lock on the server for crafted requests.
		if ( ! $disabled ) {
			printf(
				'<input type="hidden" class="hejchris-lb-logo-id" name="%s" value="%s" />',
				esc_attr( $this->field_name( 'logo' ) ),
				esc_attr( 0 < $attachment_id ? (string) $attachment_id : '' )
			);
		}

		echo '<div class="hejchris-lb-logo-preview">';

		if ( null !== $preview_url ) {
			echo '<img src="' . esc_url( $preview_url ) . '" alt="" />';
		}

		echo '</div>';

		printf(
			'<button type="button" class="button hejchris-lb-logo-select"%s>%s</button> ',
			disabled( $disabled, true, false ),
			esc_html__( 'Select logo', 'hej-login-branding' )
		);

		printf(
			'<button type="button" class="button-link button-link-delete hejchris-lb-logo-remove"%s%s>%s</button>',
			disabled( $disabled, true, false ),
			( $disabled || null === $preview_url ) ? ' hidden' : '',
			esc_html__( 'Remove', 'hej-login-branding' )
		);

		echo '</div>';
	}

	/**
	 * Renders a color input.
	 *
	 * Always renders the contrast notice container, even when empty: a live
	 * region must exist before its content changes to be announced.
	 *
	 * @param string   $field    Field name.
	 * @param string   $value    Current hex value.
	 * @param bool     $disabled Whether the control is disabled.
	 * @param string[] $notices  Contrast notices of this field.
	 * @return void
	 *
	 * @phpstan-param list<string> $notices
	 */
	public function render_color_control( string $field, string $value, bool $disabled, array $notices = array() ): void {
		$contrast_id = $this->field_id( $field ) . '-contrast';

		printf(
			'<input type="text" id="%s" name="%s" value="%s" class="%s" maxlength="7" aria-describedby="%s"%s />',
			esc_attr( $this->field_id( $field ) ),
			esc_attr( $this->field_name( $field ) ),
			esc_attr( $value ),
			esc_attr( $disabled ? 'hejchris-lb-color-locked' : 'hejchris-lb-color' ),
			esc_attr( $contrast_id ),
			disabled( $disabled, true, false )
		);

		if ( $disabled ) {
			$this->render_swatch( $value );
		}

		printf(
			'<div id="%s" class="hejchris-lb-contrast" data-field="%s" aria-live="polite" aria-atomic="true">',
			esc_attr( $contrast_id ),
			esc_attr( $field )
		);

		foreach ( $notices as $notice ) {
			echo '<p>' . esc_html( $notice ) . '</p>';
		}

		echo '</div>';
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
				__( 'Allowed HTML: %s', 'hej-login-branding' ),
				implode( ', ', $tags )
			)
		) . '</p>';
	}

	/**
	 * Renders a color swatch. The color is applied by the admin script.
	 *
	 * Setting the color through the CSSOM from admin.js, instead of a style
	 * attribute, has the benefit of working under a Content Security Policy
	 * without 'unsafe-inline' for styles.
	 *
	 * @param string $color Hex color.
	 * @return void
	 */
	public function render_swatch( string $color ): void {
		$hex = sanitize_hex_color( $color );

		if ( ! is_string( $hex ) || '' === $hex ) {
			return;
		}

		echo '<span class="hejchris-lb-swatch" data-color="' . esc_attr( $hex ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Returns the preview URL of a logo attachment.
	 *
	 * With a site ID, the attachment is looked up in that site's media library.
	 * The network logo can belong to another site than the one rendering the
	 * screen, hence SiteContext.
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
		return 'hejchris-lb-' . str_replace( '_', '-', $field );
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
