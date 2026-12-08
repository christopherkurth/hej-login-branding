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
	 * Query argument that holds the active tab, so it survives saving.
	 */
	public const TAB_ARG = 'tab';

	/**
	 * HTML ID of the settings form, which the save button in the header refers to.
	 */
	public const FORM_ID = 'hejchris-lb-form';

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
	 * Returns the field groups shown as tabs on both settings screens.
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
			// The accent color belongs here: it is only used inside the boxes and
			// its contrast is checked against the box background.
			'box'     => array(
				'title'       => __( 'Form & notices', 'hej-login-branding' ),
				'description' => __( 'The login form and the notices. The accent color is used for the login button, the checkbox, the focus ring and the left border of the welcome message and info notices. Label and border colors are derived automatically.', 'hej-login-branding' ),
				'fields'      => array( 'box_background', 'box_text_color', 'accent_color' ),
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
	 * Returns the add_settings_section() arguments that turn a group into a tab panel.
	 *
	 * All panels stay in one form and are always submitted: saving stores every
	 * field, so a form per tab would clear the fields of the other tabs.
	 * admin.css hides the inactive panels only with JavaScript.
	 *
	 * Core passes before_section through wp_kses_post(), which keeps id and class.
	 * admin.js adds the ARIA roles, because they are wrong without it.
	 *
	 * @param string $group Group key.
	 * @return array{before_section: string, after_section: string, section_class: string}
	 */
	public static function section_args( string $group ): array {
		return array(
			// %s: core inserts section_class here.
			'before_section' => '<div id="' . esc_attr( self::section_id( $group ) ) . '" class="%s">',
			'after_section'  => '</div>',
			'section_class'  => 'hejchris-lb-panel' . ( self::active_group() === $group ? ' is-active' : '' ),
		);
	}

	/**
	 * Returns a group key if it is known, otherwise an empty string.
	 *
	 * @param mixed $group Raw value, for example from the URL.
	 * @return string
	 */
	public static function sanitize_group( $group ): string {
		return is_string( $group ) && array_key_exists( $group, self::groups() ) ? $group : '';
	}

	/**
	 * Returns the group whose tab is active when the page loads.
	 *
	 * @return string
	 */
	private static function active_group(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Display only, and sanitize_group() only returns known keys.
		$group = self::sanitize_group( $_GET[ self::TAB_ARG ] ?? '' );

		return '' !== $group ? $group : (string) array_key_first( self::groups() );
	}

	/**
	 * Renders the page title with a second save button next to it.
	 *
	 * The button is outside the form and submits it through its form attribute,
	 * so it works without JavaScript and takes the same way as the button below
	 * the settings. It has no name and its own ID, because the other button
	 * already uses core's "submit" for both.
	 *
	 * @return void
	 */
	public static function render_header(): void {
		echo '<div class="hejchris-lb-header"><h1>' . esc_html( get_admin_page_title() ) . '</h1><div class="hejchris-lb-save">';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the text and the attributes.
		echo get_submit_button(
			'',
			'primary',
			'',
			false,
			array(
				'id'   => 'hejchris-lb-submit-top',
				'form' => self::FORM_ID,
			)
		);

		self::render_unsaved();

		// Core's common.js moves notices behind this element. Without it they
		// would end up behind the h1, inside the header row.
		echo '</div></div><hr class="wp-header-end">';
	}

	/**
	 * Renders the save button below the settings.
	 *
	 * @return void
	 */
	public static function render_submit(): void {
		echo '<p class="submit hejchris-lb-save">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the text and the attributes.
		echo get_submit_button( '', 'primary', 'submit', false );
		self::render_unsaved();
		echo '</p>';
	}

	/**
	 * Renders the hint about unsaved changes, which admin.js shows and hides.
	 *
	 * Not a live region: the hint exists twice, so admin.js announces it once
	 * through wp.a11y.speak().
	 *
	 * @return void
	 */
	private static function render_unsaved(): void {
		echo '<span class="hejchris-lb-unsaved" hidden>' . esc_html__( 'You have unsaved changes.', 'hej-login-branding' ) . '</span>';
	}

	/**
	 * Renders the overview of the contrast notices above the tabs.
	 *
	 * The notices themselves stay at their fields, where an inactive tab would
	 * hide them. Every color field is always rendered and only hidden, so
	 * admin.js toggles the entries without markup or strings of its own.
	 *
	 * Not a live region: the notices at the fields are announced already.
	 *
	 * @param array<string, list<string>> $contrast Contrast messages, grouped by field.
	 * @return void
	 */
	public function render_summary( array $contrast ): void {
		$labels = self::labels();

		printf(
			'<div class="notice notice-warning inline hejchris-lb-summary"%s><p>%s</p><ul>',
			array() === $contrast ? ' hidden' : '',
			esc_html__( 'Some colors may be hard to read. Check the contrast of:', 'hej-login-branding' )
		);

		foreach ( self::groups() as $group => $definition ) {
			$fields = array_intersect( $definition['fields'], Settings::COLOR_FIELDS );

			if ( array() === $fields ) {
				continue;
			}

			printf(
				'<li data-group="%s"%s>%s ',
				esc_attr( $group ),
				self::has_notice( $group, $contrast ) ? '' : ' hidden',
				esc_html(
					sprintf(
						/* translators: %s: title of a settings tab, followed by a list of its fields. */
						__( '%s:', 'hej-login-branding' ),
						$definition['title']
					)
				)
			);

			foreach ( $fields as $field ) {
				printf(
					'<span class="hejchris-lb-summary-field" data-field="%s"%s><a href="%s">%s</a></span>',
					esc_attr( $field ),
					isset( $contrast[ $field ] ) ? '' : ' hidden',
					esc_url( '#' . $this->field_id( $field ) ),
					esc_html( $labels[ $field ] ?? $field )
				);
			}

			echo '</li>';
		}

		echo '</ul></div>';
	}

	/**
	 * Renders the tabs and the panels of all groups on one white surface.
	 *
	 * The surface is core's card, so its colors and border follow the
	 * WordPress version.
	 *
	 * @param string                      $page     Page slug the sections are registered for.
	 * @param array<string, list<string>> $contrast Contrast messages, grouped by field.
	 * @return void
	 */
	public static function render_sections( string $page, array $contrast ): void {
		echo '<div class="card hejchris-lb-box">';
		self::render_tabs( $contrast );
		echo '<div class="hejchris-lb-panels">';
		do_settings_sections( $page );
		echo '</div></div>';
	}

	/**
	 * Renders the tabs of the groups.
	 *
	 * Without JavaScript these are links to the panels, which are all visible
	 * then. admin.js turns the inner element into the ARIA tablist, not the nav:
	 * a role on the nav would replace its landmark.
	 *
	 * Own classes instead of core's nav-tab, which is made for horizontal tabs
	 * on the gray page and gets other colors from the admin color schemes.
	 *
	 * @param array<string, list<string>> $contrast Contrast messages, grouped by field.
	 * @return void
	 */
	private static function render_tabs( array $contrast ): void {
		$active = self::active_group();

		printf(
			'<nav aria-label="%s"><div class="hejchris-lb-tabs">',
			esc_attr__( 'Settings sections', 'hej-login-branding' )
		);

		foreach ( self::groups() as $group => $definition ) {
			// The space before the hidden text separates it from the title in the
			// accessible name. data-title reserves the width of the bold title
			// (admin.css).
			printf(
				'<a id="%s" class="%s" href="%s" data-group="%s" data-title="%s">%s<span class="hejchris-lb-tab-warning"%s><span class="dashicons dashicons-warning" aria-hidden="true"></span><span class="screen-reader-text"> %s</span></span></a>',
				esc_attr( 'hejchris-lb-tab-' . $group ),
				esc_attr( $active === $group ? 'hejchris-lb-tab is-active' : 'hejchris-lb-tab' ),
				esc_url( '#' . self::section_id( $group ) ),
				esc_attr( $group ),
				esc_attr( $definition['title'] ),
				esc_html( $definition['title'] ),
				self::has_notice( $group, $contrast ) ? '' : ' hidden',
				esc_html__( '(contrast warning)', 'hej-login-branding' )
			);
		}

		echo '</div></nav>';
	}

	/**
	 * Whether a field of a group has a contrast notice.
	 *
	 * @param string                      $group    Group key.
	 * @param array<string, list<string>> $contrast Contrast messages, grouped by field.
	 * @return bool
	 */
	private static function has_notice( string $group, array $contrast ): bool {
		return array() !== array_intersect( self::groups()[ $group ]['fields'] ?? array(), array_keys( $contrast ) );
	}

	/**
	 * Returns the HTML ID of a group.
	 *
	 * Own prefix, because field_id() already uses hejchris-lb-message.
	 *
	 * @param string $group Group key.
	 * @return string
	 */
	private static function section_id( string $group ): string {
		return 'hejchris-lb-section-' . $group;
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
			array( 'wp-color-picker', 'dashicons' ),
			AssetVersion::get( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			self::ASSET_HANDLE,
			plugins_url( 'assets/js/admin.js', HEJCHRIS_LB_FILE ),
			array( 'jquery', 'wp-a11y', 'wp-color-picker' ),
			AssetVersion::get( 'assets/js/admin.js' ),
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
				'tabArg'      => self::TAB_ARG,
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
			'<button type="button" class="button hejchris-lb-logo-select" aria-describedby="%s"%s>%s</button> ',
			esc_attr( $this->source_id( 'logo' ) ),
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
	 * Its colors come from core's notice classes. "inline" keeps core's
	 * common.js from moving it to the top of the page.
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
			esc_attr( $contrast_id . ' ' . $this->source_id( $field ) ),
			disabled( $disabled, true, false )
		);

		if ( $disabled ) {
			$this->render_swatch( $value );
		}

		printf(
			'<div id="%s" class="notice notice-warning notice-alt inline hejchris-lb-contrast" data-field="%s" aria-live="polite" aria-atomic="true">',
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
			'<textarea id="%s" name="%s" rows="4" class="large-text" aria-describedby="%s"%s>%s</textarea>',
			esc_attr( $this->field_id( 'message' ) ),
			esc_attr( $this->field_name( 'message' ) ),
			esc_attr( $this->source_id( 'message' ) ),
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
	 * Renders where the value of a field comes from.
	 *
	 * On the site screen: the own value and what applies without it. On the
	 * network screen ($inherited is null) only what applies without a value:
	 * there is no layer above the network to tell an own value apart from.
	 *
	 * The controls reference the container with aria-describedby. Only its
	 * children are hidden: hidden children are left out of the description,
	 * while a hidden element that is referenced directly would be read out.
	 * admin.js toggles the children while typing.
	 *
	 * @param string                                         $field     Field name.
	 * @param bool                                           $is_set    Whether the field has a value on this screen.
	 * @param array{value: string|null, source: string}|null $inherited Inherited value and source, null on the network screen.
	 * @param bool                                           $locked    Whether the network enforces the field.
	 * @return void
	 */
	public function render_source( string $field, bool $is_set, ?array $inherited, bool $locked = false ): void {
		printf(
			'<div id="%s" class="description hejchris-lb-source hejchris-lb-state" data-field="%s">',
			esc_attr( $this->source_id( $field ) ),
			esc_attr( $field )
		);

		if ( $locked ) {
			// The disabled control already shows the enforced value.
			echo '<strong>' . esc_html__( 'Locked by the network', 'hej-login-branding' ) . '</strong>';
		} elseif ( null === $inherited ) {
			printf(
				'<span class="hejchris-lb-when-empty"%s><strong>%s</strong></span>',
				$is_set ? ' hidden' : '',
				esc_html( self::source_label( $field, Branding::SOURCE_DEFAULT ) )
			);
		} else {
			// The space inside the last strong element separates label and value in
			// the computed description; Chrome drops one next to the hidden swatch.
			printf(
				'<span class="hejchris-lb-when-set"%s><strong class="hejchris-lb-own">%s</strong> %s </span><strong>%s </strong>',
				$is_set ? '' : ' hidden',
				esc_html__( 'Own value', 'hej-login-branding' ),
				esc_html__( 'If left empty:', 'hej-login-branding' ),
				esc_html( self::source_label( $field, $inherited['source'] ) )
			);

			if ( null !== $inherited['value'] ) {
				$this->render_inherited_value( $field, $inherited['value'] );
			}
		}

		echo '</div>';
	}

	/**
	 * Returns the label of an inherited source.
	 *
	 * @param string $field  Field name.
	 * @param string $source One of the Branding::SOURCE_* constants.
	 * @return string
	 */
	private static function source_label( string $field, string $source ): string {
		if ( Branding::SOURCE_NETWORK === $source ) {
			return __( 'From the network', 'hej-login-branding' );
		}

		if ( Branding::SOURCE_SITE_AUTO === $source ) {
			return __( 'Automatically from this site', 'hej-login-branding' );
		}

		// Not the WordPress default once a box background is set: DerivedColors
		// then picks black or white.
		if ( 'box_text_color' === $field ) {
			return __( 'Automatic, to match the box background', 'hej-login-branding' );
		}

		return __( 'WordPress default', 'hej-login-branding' );
	}

	/**
	 * Renders an inherited value.
	 *
	 * @param string $field Field name.
	 * @param string $value Logo URL, message HTML or hex color.
	 * @return void
	 */
	private function render_inherited_value( string $field, string $value ): void {
		if ( 'logo' === $field ) {
			echo '<img class="hejchris-lb-inherited-logo" src="' . esc_url( $value ) . '" alt="" />';
		} elseif ( 'message' === $field ) {
			echo '<span class="hejchris-lb-inherited-message">' . wp_kses( $value, Settings::allowed_message_html() ) . '</span>';
		} else {
			$this->render_swatch( $value );
			echo ' <code>' . esc_html( $value ) . '</code>';
		}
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
	 * Returns the HTML ID of the line that says where a value comes from.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private function source_id( string $field ): string {
		return $this->field_id( $field ) . '-source';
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
