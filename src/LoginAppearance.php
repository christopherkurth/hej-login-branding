<?php
/**
 * Output values of the login screen.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the resolved branding into validated output values.
 *
 * Single source for the login screen and the admin preview: CSS custom
 * properties, body classes, logo URL and the login message markup.
 */
final class LoginAppearance {

	/**
	 * Prefix for CSS custom properties and body classes.
	 */
	public const PREFIX = 'eriastudio-slb';

	/**
	 * Share of black mixed into the accent color for the button hover state.
	 */
	private const HOVER_DARKEN = 0.15;

	/**
	 * Share of the box text color mixed into the box background for the box border.
	 */
	private const BORDER_MIX = 0.15;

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

		foreach ( $variables + $this->derived_variables( $variables ) as $field => $value ) {
			$declarations .= sprintf( '--%s-%s: %s;', self::PREFIX, $this->slug( $field ), $value );
		}

		return ':root{' . $declarations . '}';
	}

	/**
	 * Returns one body class per resolved field.
	 *
	 * Adds the active class whenever the stylesheet is loaded, so rules that
	 * apply to the whole branded screen bind to exactly that state.
	 *
	 * @return list<string>
	 */
	public function body_classes(): array {
		$fields = array_keys( $this->css_variables() );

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
				$derived['box_text']   = $box_text;
				$derived['box_label']  = Color::muted_text_color( $box_text, $variables['box_background'] );
				$derived['box_border'] = Color::mix( $variables['box_background'], $box_text, self::BORDER_MIX );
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
