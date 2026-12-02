<?php
/**
 * Color math for derived colors.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Pure color functions following WCAG 2.1. No WordPress dependencies.
 *
 * Kept free of WordPress so the math can be unit tested without loading
 * WordPress. LoginAppearance uses it for the derived colors, ContrastCheck
 * for the contrast notices.
 *
 * Every function that takes a hex color returns null for invalid input.
 *
 * @see https://www.w3.org/TR/WCAG21/#dfn-relative-luminance
 * @see https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio
 */
final class Color {

	/**
	 * Black.
	 */
	public const BLACK = '#000000';

	/**
	 * White.
	 */
	public const WHITE = '#ffffff';

	/**
	 * Minimum contrast ratio for normal text (WCAG 2.1 AA, 1.4.3).
	 *
	 * The normal-text value applies because login labels and links are
	 * regular-sized text, not "large text" (18pt, or 14pt bold).
	 */
	public const MIN_CONTRAST = 4.5;

	/**
	 * Strongest muting of label colors toward the background.
	 *
	 * Design choice, not a norm: labels should read visibly lighter than the
	 * box text, as core's labels do, but never below MIN_CONTRAST. Effect: on
	 * a white box black text becomes #666666 (5.7:1), on a black box white
	 * text becomes #999999 (7.4:1). On mid-tone boxes the contrast limit
	 * wins and the label stays close to the full text color.
	 */
	public const MUTE_MAX = 0.4;

	/**
	 * Step by which the muting is reduced until the contrast suffices.
	 */
	public const MUTE_STEP = 0.05;

	/**
	 * Converts a hex color (#rgb or #rrggbb, # optional) to RGB channels.
	 *
	 * @param string $hex Hex color.
	 * @return array{int, int, int}|null
	 */
	public static function to_rgb( string $hex ): ?array {
		$hex = ltrim( trim( $hex ), '#' );

		if ( 1 !== preg_match( '/^([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex ) ) {
			return null;
		}

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		return array(
			(int) hexdec( substr( $hex, 0, 2 ) ),
			(int) hexdec( substr( $hex, 2, 2 ) ),
			(int) hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * Converts RGB channels to a lowercase #rrggbb hex color.
	 *
	 * Channels are rounded and clamped to 0..255.
	 *
	 * @param array{int|float, int|float, int|float} $rgb RGB channels.
	 * @return string
	 */
	public static function to_hex( array $rgb ): string {
		$hex = '#';

		foreach ( $rgb as $channel ) {
			$hex .= sprintf( '%02x', (int) max( 0, min( 255, round( $channel ) ) ) );
		}

		return $hex;
	}

	/**
	 * Returns the relative luminance (0..1) as defined by WCAG 2.1.
	 *
	 * @param string $hex Hex color.
	 * @return float|null
	 */
	public static function relative_luminance( string $hex ): ?float {
		$rgb = self::to_rgb( $hex );

		if ( null === $rgb ) {
			return null;
		}

		$linear = array();

		// sRGB linearization exactly as written in WCAG 2.1. The threshold
		// 0.03928 comes from an older sRGB draft (the standard says 0.04045);
		// no 8-bit channel value lies between the two, so results are equal.
		foreach ( $rgb as $channel ) {
			$value    = $channel / 255;
			$linear[] = 0.03928 >= $value ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		}

		return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
	}

	/**
	 * Returns the contrast ratio (1..21) between two colors as defined by WCAG 2.1.
	 *
	 * @param string $first  Hex color.
	 * @param string $second Hex color.
	 * @return float|null
	 */
	public static function contrast_ratio( string $first, string $second ): ?float {
		$first_luminance  = self::relative_luminance( $first );
		$second_luminance = self::relative_luminance( $second );

		if ( null === $first_luminance || null === $second_luminance ) {
			return null;
		}

		$lighter = max( $first_luminance, $second_luminance );
		$darker  = min( $first_luminance, $second_luminance );

		// The 0.05 offset is part of the WCAG formula (ambient flare).
		return ( $lighter + 0.05 ) / ( $darker + 0.05 );
	}

	/**
	 * Returns black or white, whichever has the higher contrast against the background.
	 *
	 * On a tie, black wins.
	 *
	 * Black or white is enough: the better of the two always reaches at
	 * least about 4.58:1 against any background, which meets MIN_CONTRAST.
	 *
	 * @param string $background Hex color.
	 * @return string|null
	 */
	public static function best_text_color( string $background ): ?string {
		$black = self::contrast_ratio( self::BLACK, $background );
		$white = self::contrast_ratio( self::WHITE, $background );

		if ( null === $black || null === $white ) {
			return null;
		}

		return $black >= $white ? self::BLACK : self::WHITE;
	}

	/**
	 * Mixes two colors linearly in RGB.
	 *
	 * @param string $from   Hex color at amount 0.
	 * @param string $to     Hex color at amount 1.
	 * @param float  $amount Share of $to, clamped to 0..1.
	 * @return string|null
	 */
	public static function mix( string $from, string $to, float $amount ): ?string {
		$from_rgb = self::to_rgb( $from );
		$to_rgb   = self::to_rgb( $to );

		if ( null === $from_rgb || null === $to_rgb ) {
			return null;
		}

		$amount = max( 0.0, min( 1.0, $amount ) );

		return self::to_hex(
			array(
				$from_rgb[0] + ( $to_rgb[0] - $from_rgb[0] ) * $amount,
				$from_rgb[1] + ( $to_rgb[1] - $from_rgb[1] ) * $amount,
				$from_rgb[2] + ( $to_rgb[2] - $from_rgb[2] ) * $amount,
			)
		);
	}

	/**
	 * Returns the text color muted toward the background, keeping a minimum contrast.
	 *
	 * Starts at the strongest muting and reduces it step by step, so the
	 * first color that passes is the most muted one allowed. If no muted
	 * color reaches the minimum contrast, the text color is returned.
	 *
	 * @param string $text       Hex text color.
	 * @param string $background Hex background color.
	 * @param float  $min_ratio  Minimum contrast ratio.
	 * @return string|null
	 */
	public static function muted_text_color( string $text, string $background, float $min_ratio = self::MIN_CONTRAST ): ?string {
		$text_rgb = self::to_rgb( $text );

		if ( null === $text_rgb || null === self::to_rgb( $background ) ) {
			return null;
		}

		$steps = (int) round( self::MUTE_MAX / self::MUTE_STEP );

		for ( $step = $steps; 0 < $step; $step-- ) {
			$muted = (string) self::mix( $text, $background, $step * self::MUTE_STEP );

			if ( self::contrast_ratio( $muted, $background ) >= $min_ratio ) {
				return $muted;
			}
		}

		return self::to_hex( $text_rgb );
	}
}
