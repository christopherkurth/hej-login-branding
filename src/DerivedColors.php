<?php
/**
 * Colors derived from the branded colors.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Computes the colors the plugin derives at output time and never stores.
 *
 * No WordPress dependencies, so the fallback chain of the box text color can
 * be unit tested without loading WordPress. LoginAppearance passes in the
 * validated base colors and validates the result again before output.
 */
final class DerivedColors {

	/**
	 * Share of black mixed into the accent color for the button hover state.
	 *
	 * Design choice, not a norm: noticeably darker on hover, like core's
	 * primary button. The hover text color is derived separately, because
	 * the darker color can need a different one.
	 */
	private const HOVER_DARKEN = 0.15;

	/**
	 * Share of the box text color mixed into the box background for the box border.
	 *
	 * Design choice, not a norm: a subtle edge like core's form border
	 * (#c3c4c7), but derived from the box color so it fits any box. Effect:
	 * #d9d9d9 for black text on a white box, #262626 for white text on a
	 * black one. Decorative only, so it is not held to the 3:1 of WCAG
	 * 1.4.11; the input fields keep their own core borders.
	 */
	private const BORDER_MIX = 0.15;

	/**
	 * Returns all derived colors. Colors without a base color are omitted.
	 *
	 * @param array<string, string> $colors Resolved hex colors, field name => value.
	 * @return array<string, string> Variable name => hex color.
	 */
	public static function from( array $colors ): array {
		return array_filter(
			self::box( $colors ) + self::accent( $colors ),
			static fn ( ?string $color ): bool => null !== $color
		);
	}

	/**
	 * Derives the colors inside the boxes (forms and notices).
	 *
	 * Text: box_text_color, then black or white by box_background, then the
	 * WordPress text color. The last step is needed as soon as text_color is
	 * set: login.css sets that on the body, and the boxes would inherit a
	 * color meant for the page background.
	 *
	 * With only text_color set there is no label color. Labels then inherit
	 * the WordPress text color, as they do without the plugin.
	 *
	 * @param array<string, string> $colors Resolved hex colors.
	 * @return array<string, string|null>
	 */
	private static function box( array $colors ): array {
		$background = $colors['box_background'] ?? null;
		$text       = $colors['box_text_color'] ?? null;

		if ( null === $text && null !== $background ) {
			$text = Color::best_text_color( $background );
		}

		if ( null === $text ) {
			return isset( $colors['text_color'] ) ? array( 'box_text' => ContrastCheck::DEFAULT_TEXT ) : array();
		}

		$derived = array(
			'box_text'  => $text,
			// Labels exist only in the forms, so the form background is the right default.
			'box_label' => Color::muted_text_color( $text, $background ?? ContrastCheck::DEFAULT_BOX ),
		);

		// login.css removes core's box shadow together with box_border: a gray
		// shadow looks dirty on a colored or dark box. Without a box
		// background, core's border and shadow stay.
		if ( null !== $background ) {
			$derived['box_border'] = Color::mix( $background, $text, self::BORDER_MIX );
		}

		return $derived;
	}

	/**
	 * Derives the colors of the primary button and the show password button
	 * from accent_color.
	 *
	 * The show password button lies on the white input field, not on the box
	 * the accent color is checked against. accent_on_input is the accent color
	 * if it reaches the minimum for icons there (WCAG 2.1, 1.4.11). Otherwise
	 * it is omitted and the button keeps the WordPress colors.
	 *
	 * @param array<string, string> $colors Resolved hex colors.
	 * @return array<string, string|null>
	 */
	private static function accent( array $colors ): array {
		if ( ! isset( $colors['accent_color'] ) ) {
			return array();
		}

		$hover = Color::mix( $colors['accent_color'], Color::BLACK, self::HOVER_DARKEN );

		$on_input = Color::contrast_ratio( $colors['accent_color'], ContrastCheck::DEFAULT_INPUT );

		return array(
			'accent_text'       => Color::best_text_color( $colors['accent_color'] ),
			'accent_hover'      => $hover,
			'accent_hover_text' => null !== $hover ? Color::best_text_color( $hover ) : null,
			'accent_on_input'   => null !== $on_input && $on_input >= ContrastCheck::MIN_NON_TEXT ? $colors['accent_color'] : null,
		);
	}
}
