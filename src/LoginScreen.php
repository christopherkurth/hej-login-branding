<?php
/**
 * Login screen output.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the resolved branding to wp-login.php.
 */
final class LoginScreen {

	/**
	 * Stylesheet handle.
	 */
	private const STYLE_HANDLE = 'eriastudio-slb-login';

	/**
	 * Prefix for CSS custom properties and body classes.
	 */
	private const PREFIX = 'eriastudio-slb';

	/**
	 * Share of black mixed into the accent color for the button hover state.
	 */
	private const HOVER_DARKEN = 0.15;

	/**
	 * Branding resolver.
	 *
	 * @var Branding
	 */
	private Branding $branding;

	/**
	 * Constructor.
	 *
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Branding $branding ) {
		$this->branding = $branding;
	}

	/**
	 * Enqueues the login stylesheet and the resolved values as CSS custom properties.
	 *
	 * Does nothing when no styling value is resolved, so the WordPress default
	 * stays. The login message alone needs no stylesheet.
	 *
	 * @return void
	 */
	public function enqueue_styles(): void {
		$variables = $this->css_variables();

		if ( array() === $variables ) {
			return;
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			plugins_url( 'assets/css/login.css', ERIASTUDIO_SLB_FILE ),
			array(),
			ERIASTUDIO_SLB_VERSION
		);

		$declarations = '';

		foreach ( $variables + $this->derived_variables( $variables ) as $field => $value ) {
			$declarations .= sprintf( '--%s-%s: %s;', self::PREFIX, $this->slug( $field ), $value );
		}

		wp_add_inline_style( self::STYLE_HANDLE, ':root{' . $declarations . '}' );
	}

	/**
	 * Adds one body class per resolved field.
	 *
	 * @param mixed $classes Body classes.
	 * @return mixed
	 */
	public function filter_body_class( $classes ) {
		if ( ! is_array( $classes ) ) {
			return $classes;
		}

		$fields = array_keys( $this->css_variables() );

		if ( null !== $this->branding->get_message() ) {
			$fields[] = 'message';
		}

		foreach ( $fields as $field ) {
			$classes[] = self::PREFIX . '-has-' . $this->slug( $field );
		}

		return $classes;
	}

	/**
	 * Registers the login message filter.
	 *
	 * Hooked to login_form_login, which wp-login.php fires only for the
	 * login view, so the message does not appear on other views.
	 *
	 * @return void
	 */
	public function register_login_message(): void {
		add_filter( 'login_message', array( $this, 'filter_login_message' ) );
	}

	/**
	 * Prepends the login message to the existing message.
	 *
	 * @param mixed $message Existing login message HTML.
	 * @return string
	 */
	public function filter_login_message( $message ): string {
		$existing = is_string( $message ) ? $message : '';
		$text     = $this->branding->get_message();

		if ( null === $text ) {
			return $existing;
		}

		$html = wp_kses( $text, Settings::allowed_message_html() );

		if ( '' === trim( $html ) ) {
			return $existing;
		}

		return '<p class="message ' . esc_attr( self::PREFIX . '-message' ) . '">' . $html . '</p>' . $existing;
	}

	/**
	 * Filters the logo link URL.
	 *
	 * @param mixed $url Default logo link URL.
	 * @return string
	 */
	public function filter_header_url( $url ): string {
		$link = $this->branding->get_logo_link();

		if ( '' === $link ) {
			return is_string( $url ) ? $url : '';
		}

		return $link;
	}

	/**
	 * Filters the logo link text.
	 *
	 * The text is escaped here because wp-login.php prints it unescaped.
	 *
	 * @param mixed $text Default logo link text.
	 * @return string
	 */
	public function filter_header_text( $text ): string {
		$name = $this->branding->get_logo_text();

		if ( '' === $name ) {
			return is_string( $text ) ? $text : '';
		}

		return esc_html( $name );
	}

	/**
	 * Builds validated CSS values for all resolved styling fields.
	 *
	 * Single source for both the inline CSS and the body classes.
	 *
	 * @return array<string, string> Field name => CSS value.
	 */
	private function css_variables(): array {
		$resolved  = $this->branding->get_resolved();
		$variables = array();

		if ( isset( $resolved['logo'] ) ) {
			$url = esc_url_raw( $resolved['logo'] );

			if ( '' !== $url ) {
				$variables['logo'] = sprintf( 'url("%s")', $url );
			}
		}

		foreach ( Settings::COLOR_FIELDS as $field ) {
			if ( ! isset( $resolved[ $field ] ) ) {
				continue;
			}

			$color = sanitize_hex_color( $resolved[ $field ] );

			if ( is_string( $color ) && '' !== $color ) {
				$variables[ $field ] = $color;
			}
		}

		return $variables;
	}

	/**
	 * Computes the derived colors from the validated base colors.
	 *
	 * Box text and labels follow box_background, button text and the button
	 * hover color follow accent_color. A derived color is only returned when
	 * its base color is set.
	 *
	 * @param array<string, string> $variables Validated values from css_variables().
	 * @return array<string, string> Variable name => hex color.
	 */
	private function derived_variables( array $variables ): array {
		$derived = array();

		if ( isset( $variables['box_background'] ) ) {
			$box_text = Color::best_text_color( $variables['box_background'] );

			if ( null !== $box_text ) {
				$derived['box_text']  = $box_text;
				$derived['box_label'] = Color::muted_text_color( $box_text, $variables['box_background'] );
			}
		}

		if ( isset( $variables['accent_color'] ) ) {
			$hover = Color::mix( $variables['accent_color'], Color::BLACK, self::HOVER_DARKEN );

			$derived['accent_text']  = Color::best_text_color( $variables['accent_color'] );
			$derived['accent_hover'] = $hover;

			if ( null !== $hover ) {
				$derived['accent_hover_text'] = Color::best_text_color( $hover );
			}
		}

		$colors = array();

		foreach ( $derived as $name => $value ) {
			$color = null !== $value ? sanitize_hex_color( $value ) : null;

			if ( is_string( $color ) && '' !== $color ) {
				$colors[ $name ] = $color;
			}
		}

		return $colors;
	}

	/**
	 * Converts a field name to its CSS slug.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private function slug( string $field ): string {
		return str_replace( '_', '-', $field );
	}
}
