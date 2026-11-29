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
	 * Sends the output values for a branding as JSON and exits.
	 *
	 * @param Branding $branding Branding resolver built from the submitted values.
	 * @return void
	 */
	public static function send( Branding $branding ): void {
		wp_send_json_success( ( new LoginAppearance( $branding ) )->to_array() );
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
		$html .= '<button type="button" class="button button-secondary wp-hide-pw hide-if-no-js" aria-label="' . esc_attr__( 'Show password', 'site-login-branding' ) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>';
		$html .= '</div></div>';
		$html .= '<p class="forgetmenot"><input name="rememberme" type="checkbox" id="rememberme" value="forever" /> <label for="rememberme">' . esc_html__( 'Remember Me', 'site-login-branding' ) . '</label></p>';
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
		$html .= '</div></body></html>';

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
