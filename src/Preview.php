<?php
/**
 * Admin preview of the login screen.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Renders an isolated mock-up of the login screen and answers preview requests.
 *
 * The mock-up lives in a sandboxed iframe without scripts. The admin script
 * fills it with the values computed by LoginAppearance, the same code the
 * login screen uses. wp-login.php itself is never involved.
 */
final class Preview {

	/**
	 * ID of the style element that receives the CSS custom properties.
	 */
	public const VARIABLES_ID = 'eriastudio-slb-preview-vars';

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

			if ( $site_page && $branding->is_locked( $pair ) ) {
				$state = self::PAIR_NETWORK;
			} elseif ( $pair_set ) {
				$state = self::PAIR_SET;
			} else {
				$state = self::PAIR_DEFAULT;
			}

			$ratio = floor( $result['ratio'] * 10 ) / 10;

			$notices[] = array(
				'field'    => $field,
				'pair'     => $pair,
				'ratio'    => $ratio,
				'required' => $result['required'],
				'message'  => sprintf(
					self::contrast_template( $pair, $state ),
					number_format_i18n( $ratio, 1 ),
					number_format_i18n( $result['required'], 1 )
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
	 * @return string Template with %1$s (actual ratio) and %2$s (required ratio).
	 */
	private static function contrast_template( string $pair, string $state ): string {
		switch ( $pair . '|' . $state ) {
			case 'background_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default background, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'background_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the background, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'background_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the background set by the network, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'box_background|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default box background, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'box_background|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the box background, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'box_background|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the box background set by the network, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'text_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default text color, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'text_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the text color, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'text_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the text color set by the network, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'link_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default colors of links and the language switcher button, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'link_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the color of links and the language switcher button, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'link_color|' . self::PAIR_NETWORK:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the color of links and the language switcher button set by the network, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'accent_color|' . self::PAIR_DEFAULT:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the default accent color, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			case 'accent_color|' . self::PAIR_SET:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the accent color, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
			default:
				/* translators: 1: actual contrast ratio, 2: required contrast ratio. */
				return __( 'Contrast %1$s:1 to the accent color set by the network, WCAG AA requires at least %2$s:1.', 'site-login-branding' );
		}
	}

	/**
	 * Renders the preview iframe.
	 *
	 * @param string $site_name Name shown in the "Go to" link.
	 * @return void
	 */
	public static function render_frame( string $site_name ): void {
		echo '<div class="eriastudio-slb-preview">';
		echo '<h2>' . esc_html__( 'Preview', 'site-login-branding' ) . '</h2>';

		printf(
			'<iframe class="eriastudio-slb-preview-frame" sandbox="allow-same-origin" title="%s" srcdoc="%s"></iframe>',
			esc_attr__( 'Login screen preview', 'site-login-branding' ),
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- htmlspecialchars() with double encoding, so entities inside the document survive the attribute.
			htmlspecialchars( self::document( $site_name ), ENT_QUOTES | ENT_HTML5, 'UTF-8', true )
		);

		echo '<p class="description">' . esc_html__( 'Unsaved changes are shown here. The preview does not change the login screen until you save.', 'site-login-branding' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Builds the HTML document of the mock-up.
	 *
	 * @param string $site_name Name shown in the "Go to" link.
	 * @return string
	 */
	private static function document( string $site_name ): string {
		$body_classes = array( 'login', 'js', 'login-action-login', 'wp-core-ui' );

		if ( is_rtl() ) {
			$body_classes[] = 'rtl';
		}

		$body_classes[] = 'locale-' . sanitize_html_class( strtolower( str_replace( '_', '-', get_locale() ) ) );

		$html  = '<!DOCTYPE html><html ' . get_language_attributes() . '><head>';
		$html .= '<meta charset="utf-8" />';
		$html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0" />';
		$html .= self::stylesheets();
		$html .= '<style id="' . esc_attr( self::VARIABLES_ID ) . '"></style>';
		$html .= '</head><body class="' . esc_attr( implode( ' ', $body_classes ) ) . '">';
		$html .= '<div id="login">';
		$html .= '<h1 class="wp-login-logo"><a href="#">' . esc_html( $site_name ) . '</a></h1>';
		$html .= '<div id="login_error" class="notice notice-error"><p><strong>' . esc_html__( 'Error:', 'site-login-branding' ) . '</strong> ' . esc_html__( 'This is an example error message.', 'site-login-branding' ) . '</p></div>';
		$html .= '<div class="notice notice-info message"><p>' . esc_html__( 'This is an example notice.', 'site-login-branding' ) . '</p></div>';
		$html .= '<form name="loginform" id="loginform" action="#" method="post">';
		$html .= '<p><label for="user_login">' . esc_html__( 'Username or Email Address', 'site-login-branding' ) . '</label>';
		$html .= '<input type="text" name="log" id="user_login" class="input" value="" size="20" autocomplete="off" /></p>';
		$html .= '<div class="user-pass-wrap"><label for="user_pass">' . esc_html__( 'Password', 'site-login-branding' ) . '</label>';
		$html .= '<div class="wp-pwd"><input type="password" name="pwd" id="user_pass" class="input password-input" value="" size="20" autocomplete="off" />';
		$html .= '<button type="button" class="button button-secondary wp-hide-pw hide-if-no-js" data-toggle="0" aria-label="' . esc_attr__( 'Show password', 'site-login-branding' ) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>';
		$html .= '</div></div>';
		// Checked, so the accent color of the checkbox is visible.
		$html .= '<p class="forgetmenot"><input name="rememberme" type="checkbox" id="rememberme" value="forever" checked="checked" /> <label for="rememberme">' . esc_html__( 'Remember Me', 'site-login-branding' ) . '</label>';
		$html .= self::help_toggle();
		$html .= '</p>';
		$html .= '<p class="submit"><input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" value="' . esc_attr__( 'Log In', 'site-login-branding' ) . '" /></p>';
		$html .= '</form>';
		$html .= '<p id="nav"><a href="#">' . esc_html__( 'Lost your password?', 'site-login-branding' ) . '</a></p>';
		$html .= '<p id="backtoblog"><a href="#">&larr; ' . esc_html(
			sprintf(
				/* translators: %s: site or network name. */
				__( 'Go to %s', 'site-login-branding' ),
				$site_name
			)
		) . '</a></p>';
		$html .= '</div>';
		$html .= self::language_switcher();
		$html .= '</body></html>';

		return $html;
	}

	/**
	 * Returns the help toggle next to "Remember Me", as wp-login.php prints it.
	 *
	 * Uses the core function instead of a copy, so the markup follows
	 * WordPress (wp-login.php, login form, `wp_get_toggletip()`). The function
	 * exists since WordPress 7.1; before that the login screen has no help
	 * toggle either. The popover opens declaratively via `popovertarget`, so
	 * it works in the script-less sandbox.
	 *
	 * @return string
	 */
	private static function help_toggle(): string {
		if ( ! function_exists( 'wp_get_toggletip' ) ) {
			return '';
		}

		return wp_get_toggletip(
			__( 'This is an example help text.', 'site-login-branding' ),
			array( 'id' => 'rememberme-help-toggletip' )
		);
	}

	/**
	 * Returns the language switcher, following wp-login.php (`login_footer()`).
	 *
	 * Always shown, unlike the login screen, which hides it when only one
	 * language is installed: the preview has to show how the page colors
	 * apply to it. The options come from `wp_dropdown_languages()` with the
	 * same arguments as core. The sandbox blocks submitting the form.
	 *
	 * @return string
	 */
	private static function language_switcher(): string {
		$dropdown = wp_dropdown_languages(
			array(
				'id'                          => 'language-switcher-locales',
				'name'                        => 'wp_lang',
				'selected'                    => get_locale(),
				'show_available_translations' => false,
				'explicit_option_en_us'       => true,
				'languages'                   => get_available_languages(),
				'echo'                        => false,
			)
		);

		$html  = '<div class="language-switcher"><form id="language-switcher" method="get">';
		$html .= '<label for="language-switcher-locales">' . esc_html__( 'Language', 'site-login-branding' ) . '<span class="dashicons dashicons-translation" aria-hidden="true"></span></label>';
		$html .= $dropdown;
		$html .= ' <input type="submit" class="button" value="' . esc_attr_x( 'Change', 'language switcher button', 'site-login-branding' ) . '" />';
		$html .= '</form></div>';

		return $html;
	}

	/**
	 * Returns the link tags of the WordPress login styles and the plugin styles.
	 *
	 * Uses its own style registry, so the styles already printed on the admin
	 * page are not skipped here and the admin page state stays untouched.
	 *
	 * @return string
	 */
	private static function stylesheets(): string {
		$styles = new \WP_Styles();

		$styles->add(
			'eriastudio-slb-login',
			plugins_url( 'assets/css/login.css', ERIASTUDIO_SLB_FILE ),
			array( 'login' ),
			ERIASTUDIO_SLB_VERSION
		);

		$styles->add(
			'eriastudio-slb-preview',
			plugins_url( 'assets/css/preview.css', ERIASTUDIO_SLB_FILE ),
			array( 'eriastudio-slb-login' ),
			ERIASTUDIO_SLB_VERSION
		);

		ob_start();
		$styles->do_items( array( 'eriastudio-slb-preview' ) );

		return (string) ob_get_clean();
	}
}
