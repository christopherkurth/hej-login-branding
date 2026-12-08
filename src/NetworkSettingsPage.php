<?php
/**
 * Network settings screen.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Network Admin → Settings → Login Branding.
 *
 * Saved through network_admin_edit_{action}, since the Settings API does
 * not handle network options. That makes nonce, capability, whitelist and
 * redirect this class's own job (handle_save()); only the section and field
 * rendering of the Settings API is reused.
 *
 * Shares FieldRenderer and Preview with SettingsPage. Uses Branding without
 * site context, so the screen and its preview show the network values on
 * their own, not mixed with the hosting site's values.
 */
final class NetworkSettingsPage {

	/**
	 * Admin page slug.
	 */
	private const PAGE_SLUG = 'hejchris-lb-network';

	/**
	 * Settings section ID.
	 */
	private const SECTION = 'hejchris_lb_network_branding';

	/**
	 * Required capability.
	 */
	private const CAPABILITY = 'manage_network_options';

	/**
	 * Action name for network_admin_edit_{action}.
	 */
	public const EDIT_ACTION = 'hejchris_lb_network';

	/**
	 * Nonce action of the form.
	 */
	private const NONCE_ACTION = 'hejchris_lb_save_network_settings';

	/**
	 * AJAX action of the preview endpoint.
	 */
	public const PREVIEW_ACTION = 'hejchris_lb_network_preview';

	/**
	 * AJAX action of the preview document endpoint.
	 */
	public const DOCUMENT_ACTION = 'hejchris_lb_network_preview_document';

	/**
	 * Settings reader.
	 *
	 * @var Settings
	 */
	private Settings $settings;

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
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
		$this->renderer = new FieldRenderer( Settings::NETWORK_OPTION );
	}

	/**
	 * Adds the page under Settings in the network admin.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$hook_suffix = add_submenu_page(
			'settings.php',
			__( 'Login Branding', 'hej-login-branding' ),
			__( 'Login Branding', 'hej-login-branding' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		$this->hook_suffix = is_string( $hook_suffix ) ? $hook_suffix : '';
	}

	/**
	 * Registers the section and the fields for rendering.
	 *
	 * Only the rendering helpers of the Settings API are used; nothing is
	 * registered for saving.
	 *
	 * @return void
	 */
	public function register_fields(): void {
		// admin_init fires on every admin screen; register only where the
		// sections are rendered.
		if ( ! is_network_admin() ) {
			return;
		}

		$labels = FieldRenderer::labels();

		foreach ( FieldRenderer::groups() as $group => $definition ) {
			$section = self::SECTION . '_' . $group;

			add_settings_section(
				$section,
				$definition['title'],
				FieldRenderer::section_callback( $definition['description'] ),
				self::PAGE_SLUG,
				FieldRenderer::section_args( $group )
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

				if ( 'logo' === $field ) {
					add_settings_field(
						self::SECTION . '_logo_priority',
						__( 'Logo priority', 'hej-login-branding' ),
						array( $this, 'render_priority_field' ),
						self::PAGE_SLUG,
						$section
					);
				}
			}
		}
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
	 * Saves the network settings and redirects back to the page.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		// No Settings API here, so the CSRF check is ours: dies on a bad nonce.
		check_admin_referer( self::NONCE_ACTION );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to manage these settings.', 'hej-login-branding' ),
				'',
				array( 'response' => 403 )
			);
		}

		// wp_unslash(): WordPress always adds slashes to $_POST (wp_magic_quotes()).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated below by Settings::sanitize_fields() and the whitelist.
		$input = isset( $_POST[ Settings::NETWORK_OPTION ] ) ? wp_unslash( $_POST[ Settings::NETWORK_OPTION ] ) : array();
		$input = is_array( $input ) ? $input : array();

		$fields = $this->settings->sanitize_fields( $input );

		// Derived on the server, never taken from the request.
		$logo_site_id = $this->submitted_logo_site_id( $fields['logo'] );

		// Locks: known fields only, each once, and only with a value, because
		// a lock without a value would enforce nothing (CLAUDE.md). Refused
		// locks are collected to tell the admin after the redirect.
		$locked  = array();
		$dropped = array();

		if ( isset( $input['locked'] ) && is_array( $input['locked'] ) ) {
			foreach ( $input['locked'] as $field ) {
				if ( ! is_string( $field ) || ! in_array( $field, Settings::FIELDS, true ) ) {
					continue;
				}

				if ( in_array( $field, $locked, true ) || in_array( $field, $dropped, true ) ) {
					continue;
				}

				$has_value = 'logo' === $field
					? $this->is_logo_image( $fields['logo'], $logo_site_id )
					: '' !== $fields[ $field ];

				if ( $has_value ) {
					$locked[] = $field;
				} else {
					$dropped[] = $field;
				}
			}
		}

		$priority = Settings::PRIORITY_SITE_FIRST;

		if ( isset( $input['logo_priority'] ) && Settings::PRIORITY_NETWORK_FIRST === $input['logo_priority'] ) {
			$priority = Settings::PRIORITY_NETWORK_FIRST;
		}

		// Built from fixed keys only, so nothing else from the request is stored.
		$clean = array();

		foreach ( Settings::FIELDS as $field ) {
			$clean[ $field ] = $fields[ $field ];
		}

		$clean['logo_site_id']  = $logo_site_id;
		$clean['locked']        = $locked;
		$clean['logo_priority'] = $priority;

		update_site_option( Settings::NETWORK_OPTION, $clean );

		$args = array(
			'page'    => self::PAGE_SLUG,
			'updated' => '1',
		);

		$tab = $this->submitted_tab();

		if ( '' !== $tab ) {
			$args[ FieldRenderer::TAB_ARG ] = $tab;
		}

		if ( array() !== $dropped ) {
			$args['lock_dropped'] = implode( ',', $dropped );
		}

		// wp_safe_redirect() only allows our own hosts. It does not end the
		// request, so exit keeps wp-admin/network/edit.php from continuing.
		wp_safe_redirect( add_query_arg( $args, network_admin_url( 'settings.php' ) ) );
		exit;
	}

	/**
	 * Returns the tab that was active when the form was submitted.
	 *
	 * The script keeps it in the referer field, as on the site screen, where
	 * options.php redirects back to the referer. Here the redirect is built from
	 * fixed arguments, so only a known tab is taken from it.
	 *
	 * @return string Group key, empty if there is none.
	 */
	private function submitted_tab(): string {
		$query = wp_parse_url( (string) wp_get_referer(), PHP_URL_QUERY );
		$args  = array();

		wp_parse_str( is_string( $query ) ? $query : '', $args );

		return FieldRenderer::sanitize_group( $args[ FieldRenderer::TAB_ARG ] ?? '' );
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		// add_submenu_page() already restricts access; checked again so the
		// screen never relies on the menu registration alone.
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		echo '<div class="wrap">';
		FieldRenderer::render_header();

		$this->render_notices();

		echo '<div class="hejchris-lb-layout">';
		// autocomplete: without it, browsers restore earlier input on reload, and
		// admin.js would take that for the saved values.
		echo '<form id="' . esc_attr( FieldRenderer::FORM_ID ) . '" class="hejchris-lb-form" action="' . esc_url( network_admin_url( 'edit.php?action=' . self::EDIT_ACTION ) ) . '" method="post" autocomplete="off">';

		echo '<p>' . esc_html__( 'These values apply to every site that leaves a field empty.', 'hej-login-branding' ) . '</p>';

		$this->renderer->render_summary( $this->contrast_messages() );

		wp_nonce_field( self::NONCE_ACTION );
		FieldRenderer::render_sections( self::PAGE_SLUG, $this->contrast_messages() );
		FieldRenderer::render_submit();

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
	 * Read only: the network values are validated like on save and shown on
	 * the WordPress default, without any site values or automatic site logo.
	 * Nothing is stored.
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

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by Settings::normalize_network() in with_network().
		$input = isset( $_POST[ Settings::NETWORK_OPTION ] ) ? wp_unslash( $_POST[ Settings::NETWORK_OPTION ] ) : array();
		$input = is_array( $input ) ? $input : array();

		// Overwrites any submitted logo_site_id: the media library site is
		// derived on the server, as on save.
		$fields                = $this->settings->sanitize_fields( $input );
		$input['logo_site_id'] = $this->submitted_logo_site_id( $fields['logo'] );

		$settings = $this->settings->with_site( array() )->with_network( $input );

		Preview::send( new Branding( $settings, false ), false );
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

		$network = get_network();

		Preview::send_document( null !== $network ? $network->site_name : '' );
	}

	/**
	 * Returns the media library site of a submitted network logo.
	 *
	 * An unchanged logo keeps its stored site, a newly selected logo belongs
	 * to the current site, because wp.media browses the media library of the
	 * site the network admin runs on.
	 *
	 * @param int $logo Submitted attachment ID.
	 * @return int
	 */
	private function submitted_logo_site_id( int $logo ): int {
		$stored = $this->settings->get_network();

		return $logo === $stored['logo'] ? $stored['logo_site_id'] : get_current_blog_id();
	}

	/**
	 * Renders one field with its lock checkbox.
	 *
	 * The hint that a lock needs a value is shown while the field is empty.
	 * The checkbox stays enabled: handle_save() decides about the lock. As in
	 * FieldRenderer::render_source(), aria-describedby references the
	 * container and only its child is hidden.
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

		$network = $this->settings->get_network();
		$is_set  = '' !== $network[ $field ];

		if ( 'logo' === $field ) {
			$preview = $this->renderer->logo_preview_url( $network['logo'], $network['logo_site_id'] );
			// A stored ID whose image is gone counts as not set, as in Branding.
			$is_set = null !== $preview;
			$this->renderer->render_logo_control( $network['logo'], $preview, false );
			echo '<p class="description">' . esc_html__( 'The logo is selected from the media library of the main site.', 'hej-login-branding' ) . '</p>';
		} elseif ( 'message' === $field ) {
			$this->renderer->render_message_control( $network['message'], false );
		} else {
			$this->renderer->render_color_control( $field, $network[ $field ], false, $this->contrast_messages()[ $field ] ?? array() );
		}

		$this->renderer->render_source( $field, $is_set, null );

		$lock_id = $this->renderer->field_id( $field ) . '-locked';

		printf(
			'<p class="hejchris-lb-lock"><label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="%3$s" aria-describedby="%1$s-hint"%4$s /> %5$s <span class="screen-reader-text">(%6$s)</span></label></p>',
			esc_attr( $lock_id ),
			esc_attr( Settings::NETWORK_OPTION . '[locked][]' ),
			esc_attr( $field ),
			checked( in_array( $field, $network['locked'], true ), true, false ),
			esc_html__( 'Lock: sites cannot set their own value', 'hej-login-branding' ),
			// Names the field, otherwise all lock checkboxes sound the same.
			esc_html( FieldRenderer::labels()[ $field ] ?? $field )
		);

		printf(
			'<p id="%s" class="description hejchris-lb-state" data-field="%s"><span class="hejchris-lb-when-empty"%s>%s</span></p>',
			esc_attr( $lock_id . '-hint' ),
			esc_attr( $field ),
			$is_set ? ' hidden' : '',
			esc_html__( 'Add a value first: a lock on an empty field is not saved.', 'hej-login-branding' )
		);
	}

	/**
	 * Returns the contrast messages of the stored network settings, grouped by field.
	 *
	 * @return array<string, list<string>>
	 */
	private function contrast_messages(): array {
		if ( null === $this->contrast ) {
			$this->contrast = Preview::contrast_messages( new Branding( $this->settings, false ), false );
		}

		return $this->contrast;
	}

	/**
	 * Renders the logo priority choice.
	 *
	 * @return void
	 */
	public function render_priority_field(): void {
		$current = $this->settings->get_network()['logo_priority'];
		$options = array(
			Settings::PRIORITY_SITE_FIRST    => array(
				'label'       => __( 'Site logo first (default)', 'hej-login-branding' ),
				'description' => __( 'Sites without their own login logo show their theme logo or site icon. The network logo is used only if a site has neither.', 'hej-login-branding' ),
			),
			Settings::PRIORITY_NETWORK_FIRST => array(
				'label'       => __( 'Network logo first', 'hej-login-branding' ),
				'description' => __( 'Sites without their own login logo show the network logo. Their theme logo or site icon is used only if no network logo is set.', 'hej-login-branding' ),
			),
		);

		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Logo priority', 'hej-login-branding' ) . '</legend>';

		foreach ( $options as $value => $option ) {
			printf(
				'<p class="hejchris-lb-priority"><label><input type="radio" name="%s" value="%s"%s /> %s</label></p><p class="description">%s</p>',
				esc_attr( Settings::NETWORK_OPTION . '[logo_priority]' ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $option['label'] ),
				esc_html( $option['description'] )
			);
		}

		echo '<p class="description hejchris-lb-priority-note">' . esc_html__( 'A logo set on the site itself and a locked network logo always take precedence.', 'hej-login-branding' ) . '</p>';
		echo '</fieldset>';
	}

	/**
	 * Renders the notices after saving.
	 *
	 * Only fixed message codes are read from the URL. Field names are
	 * whitelisted and shown as their labels.
	 *
	 * @return void
	 */
	private function render_notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only: fixed message codes, nothing is changed.
		$updated = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		$dropped = isset( $_GET['lock_dropped'] ) && is_string( $_GET['lock_dropped'] )
			? sanitize_text_field( wp_unslash( $_GET['lock_dropped'] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( $updated ) {
			wp_admin_notice(
				esc_html__( 'Settings saved.', 'hej-login-branding' ),
				array(
					'type'        => 'success',
					'dismissible' => true,
				)
			);
		}

		$labels = FieldRenderer::labels();
		$names  = array();

		foreach ( explode( ',', $dropped ) as $field ) {
			if ( in_array( $field, Settings::FIELDS, true ) && isset( $labels[ $field ] ) && ! in_array( $labels[ $field ], $names, true ) ) {
				$names[] = $labels[ $field ];
			}
		}

		if ( array() === $names ) {
			return;
		}

		wp_admin_notice(
			esc_html(
				sprintf(
					/* translators: %s: comma-separated list of field labels. */
					_n(
						'The lock was not saved because this field is empty: %s',
						'The locks were not saved because these fields are empty: %s',
						count( $names ),
						'hej-login-branding'
					),
					implode( ', ', $names )
				)
			),
			array( 'type' => 'warning' )
		);
	}

	/**
	 * Whether an attachment is an image in the media library of a site.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @param int $site_id       Site ID of the media library.
	 * @return bool
	 */
	private function is_logo_image( int $attachment_id, int $site_id ): bool {
		if ( 0 >= $attachment_id || 0 >= $site_id || null === get_site( $site_id ) ) {
			return false;
		}

		return SiteContext::run(
			$site_id,
			static function () use ( $attachment_id ): bool {
				return wp_attachment_is_image( $attachment_id );
			}
		);
	}
}
