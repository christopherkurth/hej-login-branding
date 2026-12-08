<?php
/**
 * Contrast checks of the branded colors.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Checks the resolved colors against the WCAG 2.1 AA contrast minimums.
 *
 * No WordPress dependencies. The default colors below stand in for the side
 * of a pair that is not set. DerivedColors also uses DEFAULT_TEXT and
 * DEFAULT_BOX, so the boxes keep the WordPress text color when only the page
 * text color is set, and DEFAULT_INPUT to decide whether the accent color can
 * be used on the input fields. Only DEFAULT_TEXT is ever output on the login
 * screen.
 *
 * @phpstan-type ContrastResult array{
 *     field: string,
 *     pair: string,
 *     ratio: float,
 *     required: float,
 *     field_set: bool,
 *     pair_set: bool,
 *     background_default: string|null
 * }
 */
final class ContrastCheck {

	/**
	 * WordPress default page background: wp-admin/css/login.css, `body { background }`.
	 */
	public const DEFAULT_BACKGROUND = '#f0f0f1';

	/**
	 * WordPress default text color: wp-admin/css/login.css, `body { color }`.
	 */
	public const DEFAULT_TEXT = '#3c434a';

	/**
	 * WordPress default link color: wp-admin/css/login.css, `.login #nav a, .login #backtoblog a`.
	 */
	public const DEFAULT_LINK = '#50575e';

	/**
	 * WordPress default language switcher button color: wp-includes/css/buttons.css,
	 * `.wp-core-ui .button`, fallback of `--wp-admin-theme-color`, which is not
	 * set on wp-login.php. Kept apart from DEFAULT_ACCENT: it is a different
	 * element whose core color can change independently.
	 */
	public const DEFAULT_LINK_BUTTON = '#3858e9';

	/**
	 * WordPress default box background: wp-admin/css/login.css, `.login form { background }`.
	 */
	public const DEFAULT_BOX = '#ffffff';

	/**
	 * WordPress background of the input fields: wp-admin/css/forms.css,
	 * `input[type="password"] { background-color }`. The plugin never changes
	 * it, so it applies whatever the box background is.
	 */
	public const DEFAULT_INPUT = '#ffffff';

	/**
	 * WordPress default background of error notices: wp-admin/css/login.css,
	 * `.login .notice-error { background-color }` (WordPress 7.1).
	 */
	public const DEFAULT_ERROR_BOX = '#fcf0f0';

	/**
	 * WordPress default primary button color: wp-includes/css/buttons.css,
	 * fallback of `--wp-admin-theme-color`, which is not set on wp-login.php.
	 */
	public const DEFAULT_ACCENT = '#3858e9';

	/**
	 * Minimum contrast ratio for user interface components (WCAG 2.1 AA, 1.4.11).
	 *
	 * Used for accent_color against the box: the accent fills or outlines
	 * controls (button, checkbox, focus ring) but colors no text. The button
	 * label gets its own text color via Color::best_text_color().
	 */
	public const MIN_NON_TEXT = 3.0;

	/**
	 * Checks all pairs and returns those below their minimum.
	 *
	 * A pair is checked when at least one side has a value; the other side
	 * falls back to its WordPress default. The result is attached to the
	 * foreground field when it is set, otherwise to the background field.
	 *
	 * One field can stand for several elements that WordPress colors
	 * differently by default (link_color: links and the language switcher
	 * button; box_background: forms and error notices). When it is not set,
	 * every default is checked. Once set, the field colors all of them alike.
	 *
	 * Foreground defaults: the lowest ratio counts, because the weakest
	 * element decides whether the page stays readable. Background defaults:
	 * the first one that fails is reported, in the order of the pair, and
	 * returned as background_default (null when the background is set). So a
	 * color that already fails on the white form is reported with its ratio on
	 * white, and the error notice is only named when it alone fails.
	 *
	 * @param array<string, string> $resolved Resolved values, field name => value.
	 * @return list<ContrastResult>
	 */
	public static function check( array $resolved ): array {
		$results = array();

		foreach ( self::pairs() as $pair ) {
			$foreground     = $resolved[ $pair['foreground'] ] ?? null;
			$background     = $resolved[ $pair['background'] ] ?? null;
			$foreground_set = is_string( $foreground ) && '' !== $foreground;
			$background_set = is_string( $background ) && '' !== $background;

			if ( ! $foreground_set && ! $background_set ) {
				continue;
			}

			$foregrounds = $foreground_set ? array( $foreground ) : $pair['foreground_defaults'];
			$backgrounds = $background_set ? array( $background ) : $pair['background_defaults'];

			foreach ( $backgrounds as $background_value ) {
				$ratio = self::lowest_ratio( $foregrounds, $background_value );

				if ( null === $ratio || $ratio >= $pair['required'] ) {
					continue;
				}

				// The notice goes to a field that is set, so field_set is always true;
				// pair_set tells whether the other side is set or a WordPress default.
				$results[] = array(
					'field'              => $foreground_set ? $pair['foreground'] : $pair['background'],
					'pair'               => $foreground_set ? $pair['background'] : $pair['foreground'],
					'ratio'              => $ratio,
					'required'           => $pair['required'],
					'field_set'          => true,
					'pair_set'           => $foreground_set ? $background_set : $foreground_set,
					'background_default' => $background_set ? null : $background_value,
				);

				// One notice per pair.
				break;
			}
		}

		return $results;
	}

	/**
	 * Returns the lowest contrast ratio of several foregrounds on one background.
	 *
	 * @param string[] $foregrounds Hex colors.
	 * @param string   $background  Hex color.
	 * @return float|null Null without a valid pair of colors.
	 *
	 * @phpstan-param list<string> $foregrounds
	 */
	private static function lowest_ratio( array $foregrounds, string $background ): ?float {
		$lowest = null;

		foreach ( $foregrounds as $foreground ) {
			$ratio = Color::contrast_ratio( $foreground, $background );

			if ( null !== $ratio && ( null === $lowest || $ratio < $lowest ) ) {
				$lowest = $ratio;
			}
		}

		return $lowest;
	}

	/**
	 * Returns the checked pairs with their defaults and minimums.
	 *
	 * @return list<array{foreground: string, background: string, foreground_defaults: list<string>, background_defaults: list<string>, required: float}>
	 */
	private static function pairs(): array {
		return array(
			array(
				'foreground'          => 'text_color',
				'background'          => 'background_color',
				'foreground_defaults' => array( self::DEFAULT_TEXT ),
				'background_defaults' => array( self::DEFAULT_BACKGROUND ),
				'required'            => Color::MIN_CONTRAST,
			),
			array(
				'foreground'          => 'link_color',
				'background'          => 'background_color',
				'foreground_defaults' => array( self::DEFAULT_LINK, self::DEFAULT_LINK_BUTTON ),
				'background_defaults' => array( self::DEFAULT_BACKGROUND ),
				'required'            => Color::MIN_CONTRAST,
			),
			// No foreground default: without box_text_color the box text is chosen
			// by Color::best_text_color() and always passes, so there is nothing
			// to check.
			array(
				'foreground'          => 'box_text_color',
				'background'          => 'box_background',
				'foreground_defaults' => array(),
				'background_defaults' => array( self::DEFAULT_BOX, self::DEFAULT_ERROR_BOX ),
				'required'            => Color::MIN_CONTRAST,
			),
			array(
				'foreground'          => 'accent_color',
				'background'          => 'box_background',
				'foreground_defaults' => array( self::DEFAULT_ACCENT ),
				'background_defaults' => array( self::DEFAULT_BOX ),
				'required'            => self::MIN_NON_TEXT,
			),
		);
	}
}
