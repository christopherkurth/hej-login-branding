<?php
/**
 * Contrast checks of the branded colors.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Checks the resolved colors against the WCAG 2.1 AA contrast minimums.
 *
 * No WordPress dependencies. The default colors below are used only to
 * check a pair where one side is not set; they are never output on the
 * login screen.
 *
 * @phpstan-type ContrastResult array{
 *     field: string,
 *     pair: string,
 *     ratio: float,
 *     required: float,
 *     field_set: bool,
 *     pair_set: bool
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
	 * One foreground field can stand for several elements that WordPress
	 * colors differently by default (link_color: links and the language
	 * switcher button). When it is not set, every default is checked and the
	 * lowest ratio counts, because the weakest element decides whether the
	 * page stays readable. Once set, the field colors all of them alike.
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

			$background_value = $background_set ? $background : $pair['background_default'];
			$ratio            = null;

			foreach ( $foreground_set ? array( $foreground ) : $pair['foreground_defaults'] as $color ) {
				$candidate = Color::contrast_ratio( $color, $background_value );

				if ( null !== $candidate && ( null === $ratio || $candidate < $ratio ) ) {
					$ratio = $candidate;
				}
			}

			if ( null === $ratio || $ratio >= $pair['required'] ) {
				continue;
			}

			// The notice goes to a field that is set, so field_set is always true;
			// pair_set tells whether the other side is set or a WordPress default.
			$results[] = array(
				'field'     => $foreground_set ? $pair['foreground'] : $pair['background'],
				'pair'      => $foreground_set ? $pair['background'] : $pair['foreground'],
				'ratio'     => $ratio,
				'required'  => $pair['required'],
				'field_set' => true,
				'pair_set'  => $foreground_set ? $background_set : $foreground_set,
			);
		}

		return $results;
	}

	/**
	 * Returns the checked pairs with their defaults and minimums.
	 *
	 * @return list<array{foreground: string, background: string, foreground_defaults: list<string>, background_default: string, required: float}>
	 */
	private static function pairs(): array {
		return array(
			array(
				'foreground'          => 'text_color',
				'background'          => 'background_color',
				'foreground_defaults' => array( self::DEFAULT_TEXT ),
				'background_default'  => self::DEFAULT_BACKGROUND,
				'required'            => Color::MIN_CONTRAST,
			),
			array(
				'foreground'          => 'link_color',
				'background'          => 'background_color',
				'foreground_defaults' => array( self::DEFAULT_LINK, self::DEFAULT_LINK_BUTTON ),
				'background_default'  => self::DEFAULT_BACKGROUND,
				'required'            => Color::MIN_CONTRAST,
			),
			array(
				'foreground'          => 'accent_color',
				'background'          => 'box_background',
				'foreground_defaults' => array( self::DEFAULT_ACCENT ),
				'background_default'  => self::DEFAULT_BOX,
				'required'            => self::MIN_NON_TEXT,
			),
		);
	}
}
