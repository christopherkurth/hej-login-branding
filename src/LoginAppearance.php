<?php
/**
 * Output values of the login screen.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the resolved branding into validated output values.
 *
 * Single source for the login screen and the admin preview: CSS custom
 * properties, body classes, logo URL and the login message markup.
 * LoginScreen prints the values on wp-login.php, Preview::send() returns
 * them as JSON to admin.js, which writes them into the preview iframe. So
 * the preview cannot drift from the real login screen.
 *
 * Everything that reaches CSS passes sanitize_hex_color() or esc_url_raw()
 * here, right before output, even though Settings validated it on read.
 */
final class LoginAppearance {

	/**
	 * Prefix for CSS custom properties and body classes.
	 */
	public const PREFIX = 'hejchris-lb';

	/**
	 * Branding resolver.
	 *
	 * @var Branding
	 */
	private Branding $branding;

	/**
	 * Memoized base variables.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $variables = null;

	/**
	 * Constructor.
	 *
	 * @param Branding $branding Branding resolver.
	 */
	public function __construct( Branding $branding ) {
		$this->branding = $branding;
	}

	/**
	 * Whether any styling value is resolved.
	 *
	 * The login message alone needs no stylesheet.
	 *
	 * @return bool
	 */
	public function has_styles(): bool {
		return array() !== $this->css_variables();
	}

	/**
	 * Returns the CSS custom properties as a :root rule, or an empty string.
	 *
	 * @return string
	 */
	public function inline_css(): string {
		$variables = $this->css_variables();

		if ( array() === $variables ) {
			return '';
		}

		$declarations = '';

		// Property names come from fixed field names only, values from
		// css_variables() and derived_variables(); no input reaches CSS unchecked.
		foreach ( $variables + $this->derived_variables( $variables ) as $field => $value ) {
			$declarations .= sprintf( '--%s-%s: %s;', self::PREFIX, $this->slug( $field ), $value );
		}

		return ':root{' . $declarations . '}';
	}

	/**
	 * Returns one body class per resolved field.
	 *
	 * Every rule in login.css is bound to one of these classes, so a field
	 * without a value leaves its part of the screen in the WordPress look.
	 *
	 * The accent color has a second class for the input fields, set only when
	 * it has enough contrast there.
	 *
	 * Adds the active class whenever the stylesheet is loaded, so rules that
	 * apply to the whole branded screen bind to exactly that state.
	 *
	 * @return list<string>
	 */
	public function body_classes(): array {
		$variables = $this->css_variables();
		$fields    = array_keys( $variables );

		// A class instead of a fallback value in CSS: without it no rule applies
		// and core's colors stay, which differ per WordPress version and state.
		if ( isset( $this->derived_variables( $variables )['accent_on_input'] ) ) {
			$fields[] = 'accent_on_input';
		}

		if ( null !== $this->branding->get_message() ) {
			$fields[] = 'message';
		}

		$classes = array();

		if ( $this->has_styles() ) {
			$classes[] = self::PREFIX . '-active';
		}

		foreach ( $fields as $field ) {
			$classes[] = self::PREFIX . '-has-' . $this->slug( $field );
		}

		return $classes;
	}

	/**
	 * Returns the validated logo URL, or null to keep the WordPress default.
	 *
	 * @return string|null
	 */
	public function logo_url(): ?string {
		$logo = $this->branding->get_logo_url();

		if ( null === $logo ) {
			return null;
		}

		$url = esc_url_raw( $logo );

		return '' !== $url ? $url : null;
	}

	/**
	 * Returns the login message markup, or null when there is no message.
	 *
	 * @return string|null
	 */
	public function message_markup(): ?string {
		$text = $this->branding->get_message();

		if ( null === $text ) {
			return null;
		}

		// Filtered again at output: the markup is printed as HTML on
		// wp-login.php and inserted as HTML by admin.js in the preview.
		$html = wp_kses( $text, Settings::allowed_message_html() );

		if ( '' === trim( $html ) ) {
			return null;
		}

		return '<p class="message ' . esc_attr( self::PREFIX . '-message' ) . '">' . $html . '</p>';
	}

	/**
	 * Returns all output values for the admin preview.
	 *
	 * @return array{css: string, classes: list<string>, logo: string|null, message: string|null}
	 */
	public function to_array(): array {
		return array(
			'css'     => $this->inline_css(),
			'classes' => $this->body_classes(),
			'logo'    => $this->logo_url(),
			'message' => $this->message_markup(),
		);
	}

	/**
	 * Builds validated CSS values for all resolved styling fields.
	 *
	 * Single source for both the inline CSS and the body classes.
	 *
	 * @return array<string, string> Field name => CSS value.
	 */
	private function css_variables(): array {
		if ( null !== $this->variables ) {
			return $this->variables;
		}

		$resolved  = $this->branding->get_resolved();
		$variables = array();

		// esc_url_raw() drops quotes, backslashes, whitespace and disallowed
		// protocols, so the URL cannot break out of the url("...") string.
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

		$this->variables = $variables;

		return $this->variables;
	}

	/**
	 * Returns the validated derived colors.
	 *
	 * DerivedColors computes them from the validated base colors.
	 *
	 * @param array<string, string> $variables Validated values from css_variables().
	 * @return array<string, string> Variable name => hex color.
	 */
	private function derived_variables( array $variables ): array {
		// Color always returns well-formed hex, but derived values go into CSS
		// too, so they pass the same sanitize_hex_color() gate as stored ones.
		$colors = array();

		foreach ( DerivedColors::from( $variables ) as $name => $value ) {
			$color = sanitize_hex_color( $value );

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
