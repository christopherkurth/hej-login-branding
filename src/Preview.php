<?php
/**
 * Admin preview of the login screen.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Renders an isolated mock-up of the login screen and answers preview requests.
 *
 * The mock-up is served by an admin-ajax endpoint and shown in a sandboxed
 * iframe without scripts. The admin script
 * fills it with the values computed by LoginAppearance, the same code the
 * login screen uses. wp-login.php itself is never involved.
 *
 * Why an iframe with sandbox="allow-same-origin" and no allow-scripts:
 * same origin lets admin.js in the parent page write the values into the
 * frame's document. Scripts stay off, because allow-scripts together with
 * allow-same-origin would let the framed page lift its own sandbox. Without
 * scripts nothing runs inside the frame, and the sandbox also blocks form
 * submission.
 *
 * Why a src URL served by admin-ajax instead of srcdoc: in WordPress
 * Playground the service worker does not serve srcdoc documents, so their
 * stylesheets would not load. A real request runs through the service worker.
 *
 * Used by SettingsPage and NetworkSettingsPage, which check nonce and
 * capability before calling in, and by them for the contrast notices next
 * to the color fields (via ContrastCheck).
 */
final class Preview {

	/**
	 * ID of the style element that receives the CSS custom properties.
	 */
	public const VARIABLES_ID = 'hejchris-lb-preview-vars';

	/**
	 * Contrast state of the other side of a pair: WordPress default.
	 */
	private const PAIR_DEFAULT = 'default';

	/**
	 * Contrast state of the other side of a pair: value set.
	 */
	private const PAIR_SET = 'set';

	/**
	 * Contrast state of the other side of a pair: value locked by the network.
	 */
	private const PAIR_NETWORK = 'network';

	/**
	 * Contrast state of a pair that fails only on the WordPress default
	 * background of error notices, not on the white form.
	 */
	private const PAIR_ERROR_NOTICE = 'error_notice';

	/**
	 * Sends the output values and contrast notices for a branding as JSON and exits.
	 *
	 * @param Branding $branding  Branding resolver built from the submitted values.
	 * @param bool     $site_page Whether the request comes from the site settings page.
	 * @return void
	 */
	public static function send( Branding $branding, bool $site_page ): void {
		$data             = ( new LoginAppearance( $branding ) )->to_array();
		$data['contrast'] = self::contrast_notices( $branding, $site_page );

		wp_send_json_success( $data );
	}

	/**
	 * Returns the contrast notices of a branding.
	 *
	 * On the site page a notice moves from a field locked by the network to
	 * the other field of its pair. When both are locked, the site admin has
	 * no influence and the notice is dropped.
	 *
	 * @param Branding $branding  Branding resolver.
	 * @param bool     $site_page Whether the notices are shown on the site settings page.
	 * @return list<array{field: string, pair: string, ratio: float, required: float, message: string}>
	 */
	public static function contrast_notices( Branding $branding, bool $site_page ): array {
		$notices = array();

		foreach ( ContrastCheck::check( $branding->get_resolved() ) as $result ) {
			$field    = $result['field'];
			$pair     = $result['pair'];
			$pair_set = $result['pair_set'];

			if ( $site_page && $branding->is_locked( $field ) ) {
				if ( $branding->is_locked( $pair ) ) {
					continue;
				}

				$field    = $result['pair'];
				$pair     = $result['field'];
				$pair_set = $result['field_set'];
			}

			// Checked first: the notice must name the background its ratio was
			// computed on, also when it moved away from a locked text color.
			if ( ContrastCheck::DEFAULT_ERROR_BOX === $result['background_default'] ) {
				$state = self::PAIR_ERROR_NOTICE;
			} elseif ( $site_page && $branding->is_locked( $pair ) ) {
				$state = self::PAIR_NETWORK;
			} elseif ( $pair_set ) {
				$state = self::PAIR_SET;
			} else {
				$state = self::PAIR_DEFAULT;
			}

			// Round down: 4.48 must not be shown as "4.5:1" next to a
			// requirement of 4.5:1 it does not meet.
			$ratio = floor( $result['ratio'] * 10 ) / 10;

			$notices[] = array(
				'field'    => $field,
				'pair'     => $pair,
				'ratio'    => $ratio,
				'required' => $result['required'],
				'message'  => sprintf(
					self::contrast_template( $pair, $state ),
					number_format_i18n( $ratio, 1 ),
					number_format_i18n( $result['required'], 1 ),
					ContrastCheck::DEFAULT_ERROR_BOX
				),
			);
		}

		return $notices;
	}

	/**
	 * Groups the contrast messages by the field they are shown at.
	 *
	 * @param Branding $branding  Branding resolver.
	 * @param bool     $site_page Whether the notices are shown on the site settings page.
	 * @return array<string, list<string>>
	 */
	public static function contrast_messages( Branding $branding, bool $site_page ): array {
		$messages = array();

		foreach ( self::contrast_notices( $branding, $site_page ) as $notice ) {
			$messages[ $notice['field'] ][] = $notice['message'];
		}

		return $messages;
	}

	/**
	 * Returns the message template for the other side of a pair.
	 *
	 * Complete sentences per case, so translators can phrase each freely.
	 *
	 * @param string $pair  Field name of the other side.
	 * @param string $state One of the PAIR_* constants.
	 * @return string Template with %1$s (actual ratio), %2$s (required ratio) and,
	 *                for PAIR_ERROR_NOTICE, %3$s (background of error notices).
	 */
	private static function contrast_template( string $pair, string $state ): string {
		switch ( $pair . '|' . $state ) {
			case 'background_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default background, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'background_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the background, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'background_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the background set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'box_background|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default box background, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'box_background|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the box background, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'box_background|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the box background set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'box_background|' . self::PAIR_ERROR_NOTICE:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio, 3: hex color. */
				return __( 'Contrast %1$s:1 to the default background of error notices (%3$s), WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'text_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default text color, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'text_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the text color, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'text_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the text color set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'link_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default colors of links and the language switcher button, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'link_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the color of links and the language switcher button, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'link_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the color of links and the language switcher button set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			// Only these two states for this field: ContrastCheck reports at
			// box_text_color itself, unless the network locks it and the notice moves.
			case 'box_text_color|' . self::PAIR_ERROR_NOTICE:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio, 3: hex color. */
				return __( 'The form text color set by the network has a contrast of %1$s:1 to the default background of error notices (%3$s), WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'box_text_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the form text color set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'accent_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default accent color, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			case 'accent_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the accent color, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
			default:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the accent color set by the network, WCAG AA requires at least %2$s:1.', 'hej-login-branding' );
		}
	}

	/**
	 * Renders the preview iframe.
	 *
	 * Callers pass a relative admin-ajax URL, so the frame always shares the
	 * origin of the admin page (also with domain mapping or in Playground);
	 * otherwise allow-same-origin would not give admin.js access to it.
	 *
	 * @param string $document_url URL of the preview document endpoint.
	 * @return void
	 */
	public static function render_frame( string $document_url ): void {
		echo '<div class="hejchris-lb-preview">';
		echo '<h2>' . esc_html__( 'Preview', 'hej-login-branding' ) . '</h2>';

		printf(
			'<iframe class="hejchris-lb-preview-frame" sandbox="allow-same-origin" title="%s" src="%s"></iframe>',
			esc_attr__( 'Login screen preview', 'hej-login-branding' ),
			esc_url( $document_url )
		);

		echo '<p class="description">' . esc_html__( 'Unsaved changes are shown here. The preview does not change the login screen until you save.', 'hej-login-branding' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Outputs the HTML document of the mock-up and exits.
	 *
	 * Callers check the nonce and the capability first.
	 *
	 * @param string $site_name Name shown in the "Go to" link.
	 * @return never
	 */
	public static function send_document( string $site_name ): never {
		self::render_document( $site_name );
		exit;
	}

	/**
	 * Outputs the HTML document of the mock-up.
	 *
	 * @param string $site_name Name shown in the "Go to" link.
	 * @return void
	 */
	private static function render_document( string $site_name ): void {
		// Body classes and element IDs mirror wp-login.php, so core's login
		// CSS and login.css match the mock-up with the same selectors.
		// admin-color-modern: wp-login.php sets it for everyone, whatever scheme
		// a user has chosen. It defines --wp-admin-theme-color (wp-base-styles,
		// admin-schemes.css), which core's checked checkbox uses without a
		// fallback. Before WordPress 7.0 no login style refers to the class.
		$body_classes = array( 'login', 'js', 'login-action-login', 'wp-core-ui', 'admin-color-modern' );

		if ( is_rtl() ) {
			$body_classes[] = 'rtl';
		}

		$body_classes[] = 'locale-' . sanitize_html_class( strtolower( str_replace( '_', '-', get_locale() ) ) );

		echo '<!DOCTYPE html><html ';
		language_attributes();
		echo '><head>';
		echo '<meta charset="utf-8" />';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1.0" />';
		self::render_stylesheets();
		echo '<style id="' . esc_attr( self::VARIABLES_ID ) . '"></style>';
		echo '</head><body class="' . esc_attr( implode( ' ', $body_classes ) ) . '">';
		echo '<div id="login">';
		echo '<h1 class="wp-login-logo"><a href="#">' . esc_html( $site_name ) . '</a></h1>';
		echo '<div id="login_error" class="notice notice-error"><p><strong>' . esc_html__( 'Error:', 'hej-login-branding' ) . '</strong> ' . esc_html__( 'This is an example error message.', 'hej-login-branding' ) . '</p></div>';
		echo '<div class="notice notice-info message"><p>' . esc_html__( 'This is an example notice.', 'hej-login-branding' ) . '</p></div>';
		echo '<form name="loginform" id="loginform" action="#" method="post">';
		echo '<p><label for="user_login">' . esc_html__( 'Username or Email Address', 'hej-login-branding' ) . '</label>';
		echo '<input type="text" name="log" id="user_login" class="input" value="" size="20" autocomplete="off" /></p>';
		echo '<div class="user-pass-wrap"><label for="user_pass">' . esc_html__( 'Password', 'hej-login-branding' ) . '</label>';
		echo '<div class="wp-pwd"><input type="password" name="pwd" id="user_pass" class="input password-input" value="" size="20" autocomplete="off" />';
		echo '<button type="button" class="button button-secondary wp-hide-pw hide-if-no-js" data-toggle="0" aria-label="' . esc_attr__( 'Show password', 'hej-login-branding' ) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>';
		echo '</div></div>';
		// Checked, so the accent color of the checkbox is visible.
		echo '<p class="forgetmenot"><input name="rememberme" type="checkbox" id="rememberme" value="forever" checked="checked" /> <label for="rememberme">' . esc_html__( 'Remember Me', 'hej-login-branding' ) . '</label>';
		self::render_help_toggle();
		echo '</p>';
		echo '<p class="submit"><input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" value="' . esc_attr__( 'Log In', 'hej-login-branding' ) . '" /></p>';
		echo '</form>';
		echo '<p id="nav"><a href="#">' . esc_html__( 'Lost your password?', 'hej-login-branding' ) . '</a></p>';
		echo '<p id="backtoblog"><a href="#">&larr; ' . esc_html(
			sprintf(
				/* translators: %s: site or network name. */
				__( 'Go to %s', 'hej-login-branding' ),
				$site_name
			)
		) . '</a></p>';
		echo '</div>';
		self::render_language_switcher();
		echo '</body></html>';
	}

	/**
	 * Outputs the help toggle next to "Remember Me", as wp-login.php prints it.
	 *
	 * Uses the core function instead of a copy, so the markup follows
	 * WordPress (wp-login.php, login form, `wp_get_toggletip()`). The function
	 * exists since WordPress 7.1; before that the login screen has no help
	 * toggle either. The popover opens declaratively via `popovertarget`, so
	 * it works in the script-less sandbox.
	 *
	 * @return void
	 */
	private static function render_help_toggle(): void {
		if ( ! function_exists( 'wp_get_toggletip' ) ) {
			return;
		}

		// Core escapes the text and attributes itself and wp-login.php echoes
		// the result unchanged. wp_kses_post() would strip the popover
		// attributes the toggle depends on.
		echo wp_get_toggletip( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			__( 'This is an example help text.', 'hej-login-branding' ),
			array( 'id' => 'rememberme-help-toggletip' )
		);
	}

	/**
	 * Outputs the language switcher, following wp-login.php (`login_footer()`).
	 *
	 * Always shown, unlike the login screen, which hides it when only one
	 * language is installed: the preview has to show how the page colors
	 * apply to it. The options come from `wp_dropdown_languages()` with the
	 * same arguments as core. The sandbox blocks submitting the form.
	 *
	 * @return void
	 */
	private static function render_language_switcher(): void {
		echo '<div class="language-switcher"><form id="language-switcher" method="get">';
		echo '<label for="language-switcher-locales">' . esc_html__( 'Language', 'hej-login-branding' ) . '<span class="dashicons dashicons-translation" aria-hidden="true"></span></label>';

		// Core prints the escaped select directly.
		wp_dropdown_languages(
			array(
				'id'                          => 'language-switcher-locales',
				'name'                        => 'wp_lang',
				'selected'                    => get_locale(),
				'show_available_translations' => false,
				'explicit_option_en_us'       => true,
				'languages'                   => get_available_languages(),
				'echo'                        => true,
			)
		);

		echo ' <input type="submit" class="button" value="' . esc_attr_x( 'Change', 'language switcher button', 'hej-login-branding' ) . '" />';
		echo '</form></div>';
	}

	/**
	 * Outputs the link tags of the WordPress login styles and the plugin styles.
	 *
	 * Uses its own style registry, so the global style queue stays untouched.
	 * The global wp_styles() queue belongs to the admin request: enqueueing
	 * there would mix admin styles into the mock-up, or the login styles
	 * into later output. A fresh WP_Styles still carries core's default
	 * registrations (wp_default_styles), so the 'login' dependency resolves
	 * to wp-admin/css/login.css with its own dependencies.
	 *
	 * @return void
	 */
	private static function render_stylesheets(): void {
		$styles = new \WP_Styles();

		$styles->add(
			'hejchris-lb-login',
			plugins_url( 'assets/css/login.css', HEJCHRIS_LB_FILE ),
			array( 'login' ),
			AssetVersion::get( 'assets/css/login.css' )
		);

		$styles->add(
			'hejchris-lb-preview',
			plugins_url( 'assets/css/preview.css', HEJCHRIS_LB_FILE ),
			array( 'hejchris-lb-login' ),
			AssetVersion::get( 'assets/css/preview.css' )
		);

		$styles->do_items( array( 'hejchris-lb-preview' ) );
	}
}
