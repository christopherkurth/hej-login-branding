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
 *
 * The Settings API handles nonce, capability and storing via options.php;
 * sanitize() is its sanitize_callback. Reads through Settings, shows what a
 * site inherits through Branding, renders with FieldRenderer and serves the
 * two preview endpoints through Preview.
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
	 * Required capability.
	 */
	private const CAPABILITY = 'manage_options';

	/**
	 * AJAX action of the preview endpoint.
	 */
	public const PREVIEW_ACTION = 'eriastudio_slb_preview';

	/**
	 * AJAX action of the preview document endpoint.
	 */
	public const DOCUMENT_ACTION = 'eriastudio_slb_preview_document';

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
	 * Field renderer.
	 *
	 * @var FieldRenderer
	 */
	private FieldRenderer $renderer;

	/**
	 * Hook suffix of the admin page.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Memoized contrast messages, grouped by field.
	 *
	 * @var array<string, list<string>>|null
	 */
	private ?array $contrast = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings reader.
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Settings $settings, Branding $branding ) {
		$this->settings = $settings;
		$this->branding = $branding;
		$this->renderer = new FieldRenderer( Settings::SITE_OPTION );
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

		$labels = FieldRenderer::labels();

		foreach ( FieldRenderer::groups() as $group => $definition ) {
			$section = self::SECTION . '_' . $group;

			add_settings_section(
				$section,
				$definition['title'],
				FieldRenderer::section_callback( $definition['description'] ),
				self::PAGE_SLUG
			);

			foreach ( $definition['fields'] as $field ) {
				$args = array( 'field' => $field );

				if ( 'logo' !== $field ) {
					$args['label_for'] = $this->renderer->field_id( $field );
				}

				add_settings_field(
					self::SECTION . '_' . $field,
					$labels[ $field ] ?? $field,
					array( $this, 'render_field' ),
					self::PAGE_SLUG,
					$section,
					$args
				);
			}
		}
	}

	/**
	 * Sanitizes the submitted site settings.
	 *
	 * Uses the same validation as reading. Only branded fields are kept.
	 * Fields locked by the network keep their previously stored value,
	 * whatever the form submits: a locked control is disabled in the form,
	 * but a crafted request must not be able to bypass the lock either.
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

		$this->renderer->enqueue_assets( self::PREVIEW_ACTION, wp_create_nonce( self::PREVIEW_ACTION ) );
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		// add_options_page() already restricts access; checked again so the
		// screen never relies on the menu registration alone.
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<div class="eriastudio-slb-layout">';
		echo '<form class="eriastudio-slb-form" action="' . esc_url( admin_url( 'options.php' ) ) . '" method="post">';

		echo '<p>' . esc_html__( 'Leave a field empty to use the value shown below it.', 'site-login-branding' ) . '</p>';

		settings_fields( self::OPTION_GROUP );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();

		echo '</form>';

		// Relative URL keeps the frame on the admin page's origin (see
		// Preview::render_frame()). Both preview endpoints share one nonce
		// action, because they serve the same screen.
		Preview::render_frame(
			add_query_arg(
				array(
					'action' => self::DOCUMENT_ACTION,
					'nonce'  => wp_create_nonce( self::PREVIEW_ACTION ),
				),
				admin_url( 'admin-ajax.php', 'relative' )
			)
		);

		echo '</div></div>';
	}

	/**
	 * Answers a preview request with the output values of the submitted form.
	 *
	 * Read only: the submitted values are validated like on save, combined
	 * with the stored network settings (locked fields win), and nothing is
	 * stored.
	 *
	 * Nonce first, then capability: check_ajax_referer() dies on a bad
	 * nonce, wp_send_json_error() ends the request on a missing capability.
	 *
	 * @return void
	 */
	public function handle_preview(): void {
		check_ajax_referer( self::PREVIEW_ACTION, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		// wp_unslash(): WordPress always adds slashes to $_POST (wp_magic_quotes()).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by Settings::sanitize_fields() in with_site().
		$input = isset( $_POST[ Settings::SITE_OPTION ] ) ? wp_unslash( $_POST[ Settings::SITE_OPTION ] ) : array();

		Preview::send( new Branding( $this->settings->with_site( is_array( $input ) ? $input : array() ) ), true );
	}

	/**
	 * Answers a preview document request with the mock-up of the login screen.
	 *
	 * Read only, nothing is stored. Same nonce and capability checks as
	 * handle_preview(); wp_die() because the response is HTML, not JSON.
	 *
	 * @return void
	 */
	public function handle_document(): void {
		check_ajax_referer( self::PREVIEW_ACTION, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}

		Preview::send_document( (string) get_bloginfo( 'name' ) );
	}

	/**
	 * Renders one field with its inherited value.
	 *
	 * @param mixed $args Field arguments.
	 * @return void
	 */
	public function render_field( $args ): void {
		$field = is_array( $args ) && isset( $args['field'] ) && is_string( $args['field'] ) ? $args['field'] : '';

		// Field whitelist: the name selects array keys and form names below.
		if ( ! in_array( $field, Settings::FIELDS, true ) ) {
			return;
		}

		$locked    = $this->branding->is_locked( $field );
		$inherited = $this->branding->resolve_inherited( $field );
		$site      = $this->settings->get_site();

		if ( 'logo' === $field ) {
			$preview = $locked ? $inherited['value'] : $this->renderer->logo_preview_url( $site['logo'] );
			$this->renderer->render_logo_control( $locked ? 0 : $site['logo'], $preview, $locked );
		} elseif ( 'message' === $field ) {
			$this->renderer->render_message_control( $locked ? (string) $inherited['value'] : $site['message'], $locked );
		} else {
			$this->renderer->render_color_control(
				$field,
				$locked ? (string) $inherited['value'] : $site[ $field ],
				$locked,
				$this->contrast_messages()[ $field ] ?? array()
			);
		}

		if ( $locked ) {
			echo '<p class="description eriastudio-slb-locked">' . esc_html__( 'Set by the network.', 'site-login-branding' ) . '</p>';
			return;
		}

		$this->render_inherited( $field, $inherited );
	}

	/**
	 * Returns the contrast messages of the stored settings, grouped by field.
	 *
	 * @return array<string, list<string>>
	 */
	private function contrast_messages(): array {
		if ( null === $this->contrast ) {
			$this->contrast = Preview::contrast_messages( $this->branding, true );
		}

		return $this->contrast;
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
			$this->renderer->render_swatch( $inherited['value'] );
			echo ' <code>' . esc_html( $inherited['value'] ) . '</code>';
		}

		echo '</div>';
	}
}
