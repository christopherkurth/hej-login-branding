<?php
/**
 * Site settings screen.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Settings → Login Branding, built on the Settings API.
 */
final class SettingsPage {

	/**
	 * Admin page slug.
	 */
	private const PAGE_SLUG = 'eriastudio-slb';

	/**
	 * Settings API option group.
	 */
	private const OPTION_GROUP = 'eriastudio_slb';

	/**
	 * Settings section ID.
	 */
	private const SECTION = 'eriastudio_slb_branding';

	/**
	 * Script and style handle.
	 */
	private const ASSET_HANDLE = 'eriastudio-slb-admin';

	/**
	 * Required capability.
	 */
	private const CAPABILITY = 'manage_options';

	/**
	 * Settings reader.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Branding resolver.
	 *
	 * @var Branding
	 */
	private Branding $branding;

	/**
	 * Hook suffix of the admin page.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings reader.
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Settings $settings, Branding $branding ) {
		$this->settings = $settings;
		$this->branding = $branding;
	}

	/**
	 * Adds the page under Settings.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$hook_suffix = add_options_page(
			__( 'Login Branding', 'site-login-branding' ),
			__( 'Login Branding', 'site-login-branding' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		$this->hook_suffix = is_string( $hook_suffix ) ? $hook_suffix : '';
	}

	/**
	 * Registers the setting, the section and the fields.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			Settings::SITE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			self::SECTION,
			'',
			array( $this, 'render_section' ),
			self::PAGE_SLUG
		);

		$fields = array(
			'logo'             => __( 'Logo', 'site-login-branding' ),
			'background_color' => __( 'Background color', 'site-login-branding' ),
			'text_color'       => __( 'Text color', 'site-login-branding' ),
			'link_color'       => __( 'Link color', 'site-login-branding' ),
			'accent_color'     => __( 'Accent color', 'site-login-branding' ),
			'box_background'   => __( 'Box background', 'site-login-branding' ),
			'message'          => __( 'Welcome message', 'site-login-branding' ),
		);

		foreach ( $fields as $field => $label ) {
			$args = array( 'field' => $field );

			if ( 'logo' !== $field ) {
				$args['label_for'] = $this->field_id( $field );
			}

			add_settings_field(
				self::SECTION . '_' . $field,
				$label,
				array( $this, 'render_field' ),
				self::PAGE_SLUG,
				self::SECTION,
				$args
			);
		}
	}

	/**
	 * Sanitizes the submitted site settings.
	 *
	 * Uses the same validation as reading. Only branded fields are kept.
	 * Fields locked by the network keep their previously stored value,
	 * whatever the form submits.
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string, int|string>
	 */
	public function sanitize( $input ): array {
		$validated = $this->settings->sanitize_fields( is_array( $input ) ? $input : array() );
		$stored    = $this->settings->get_site();
		$clean     = array();

		foreach ( Settings::FIELDS as $field ) {
			$clean[ $field ] = $this->branding->is_locked( $field ) ? $stored[ $field ] : $validated[ $field ];
		}

		return $clean;
	}

	/**
	 * Enqueues the page assets on this page only.
	 *
	 * @param mixed $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $this->hook_suffix !== $hook_suffix ) {
			return;
		}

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
			)
		);
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<form action="' . esc_url( admin_url( 'options.php' ) ) . '" method="post">';

		settings_fields( self::OPTION_GROUP );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();

		echo '</form></div>';
	}

	/**
	 * Renders the section intro.
	 *
	 * @return void
	 */
	public function render_section(): void {
		echo '<p>' . esc_html__( 'Leave a field empty to use the value shown below it.', 'site-login-branding' ) . '</p>';
	}

	/**
	 * Renders one field with its inherited value.
	 *
	 * @param mixed $args Field arguments.
	 * @return void
	 */
	public function render_field( $args ): void {
		$field = is_array( $args ) && isset( $args['field'] ) && is_string( $args['field'] ) ? $args['field'] : '';

		if ( ! in_array( $field, Settings::FIELDS, true ) ) {
			return;
		}

		$locked    = $this->branding->is_locked( $field );
		$inherited = $this->branding->resolve_inherited( $field );
		$site      = $this->settings->get_site();

		if ( 'logo' === $field ) {
			$preview = $locked ? $inherited['value'] : $this->site_logo_preview( $site['logo'] );
			$this->render_logo_control( $locked ? 0 : $site['logo'], $preview, $locked );
		} elseif ( 'message' === $field ) {
			$this->render_message_control( $locked ? (string) $inherited['value'] : $site['message'], $locked );
		} else {
			$this->render_color_control( $field, $locked ? (string) $inherited['value'] : $site[ $field ], $locked );
		}

		if ( $locked ) {
			echo '<p class="description eriastudio-slb-locked">' . esc_html__( 'Set by the network.', 'site-login-branding' ) . '</p>';
			return;
		}

		$this->render_inherited( $field, $inherited );
	}

	/**
	 * Renders the logo picker.
	 *
	 * @param int         $attachment_id Stored attachment ID.
	 * @param string|null $preview_url   Preview image URL.
	 * @param bool        $disabled      Whether the control is disabled.
	 * @return void
	 */
	private function render_logo_control( int $attachment_id, ?string $preview_url, bool $disabled ): void {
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
	private function render_color_control( string $field, string $value, bool $disabled ): void {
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
	private function render_message_control( string $value, bool $disabled ): void {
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
	 * Renders what applies when the field is left empty, and where it comes from.
	 *
	 * @param string                                    $field     Field name.
	 * @param array{value: string|null, source: string} $inherited Inherited value and source.
	 * @return void
	 */
	private function render_inherited( string $field, array $inherited ): void {
		echo '<div class="description eriastudio-slb-inherited">';

		if ( null === $inherited['value'] ) {
			echo esc_html__( 'If left empty: WordPress default.', 'site-login-branding' );
			echo '</div>';
			return;
		}

		if ( Branding::SOURCE_SITE_AUTO === $inherited['source'] ) {
			echo esc_html__( 'If left empty, automatically from this site:', 'site-login-branding' );
		} else {
			echo esc_html__( 'If left empty, network default:', 'site-login-branding' );
		}

		echo ' ';

		if ( 'logo' === $field ) {
			echo '<img class="eriastudio-slb-inherited-logo" src="' . esc_url( $inherited['value'] ) . '" alt="" />';
		} elseif ( 'message' === $field ) {
			echo '<span class="eriastudio-slb-inherited-message">' . wp_kses( $inherited['value'], Settings::allowed_message_html() ) . '</span>';
		} else {
			$this->render_swatch( $inherited['value'] );
			echo ' <code>' . esc_html( $inherited['value'] ) . '</code>';
		}

		echo '</div>';
	}

	/**
	 * Renders a color swatch. The color is applied by the admin script.
	 *
	 * @param string $color Hex color.
	 * @return void
	 */
	private function render_swatch( string $color ): void {
		$hex = sanitize_hex_color( $color );

		if ( ! is_string( $hex ) || '' === $hex ) {
			return;
		}

		echo '<span class="eriastudio-slb-swatch" data-color="' . esc_attr( $hex ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Returns the preview URL of the site's own logo.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|null
	 */
	private function site_logo_preview( int $attachment_id ): ?string {
		if ( 0 >= $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'medium' );

		return is_string( $url ) && '' !== $url ? $url : null;
	}

	/**
	 * Returns the HTML ID of a field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private function field_id( string $field ): string {
		return 'eriastudio-slb-' . str_replace( '_', '-', $field );
	}

	/**
	 * Returns the form name of a field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private function field_name( string $field ): string {
		return Settings::SITE_OPTION . '[' . $field . ']';
	}
}
