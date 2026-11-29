<?php
/**
 * Tests for the color math.
 *
 * Expected values come from the WCAG 2.1 definitions and from the WebAIM
 * contrast checker (https://webaim.org/resources/contrastchecker/), never
 * from the implementation.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding\Tests;

use eriastudio\SiteLoginBranding\Color;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Color.
 */
#[CoversClass( Color::class )]
final class ColorTest extends TestCase {

	/**
	 * Tolerance for ratios; WebAIM rounds to two decimals.
	 */
	private const RATIO_DELTA = 0.01;

	/**
	 * Known contrast ratios from WebAIM.
	 *
	 * @return array<string, array{string, string, float}>
	 */
	public static function known_ratios(): array {
		return array(
			'black on white'         => array( '#000000', '#ffffff', 21.0 ),
			'#767676 on white'       => array( '#767676', '#ffffff', 4.54 ),
			'#595959 on white (AAA)' => array( '#595959', '#ffffff', 7.0 ),
			'#777777 on white'       => array( '#777777', '#ffffff', 4.48 ),
			'#949494 on white'       => array( '#949494', '#ffffff', 3.03 ),
			'#666666 on white'       => array( '#666666', '#ffffff', 5.74 ),
			'white on white'         => array( '#ffffff', '#ffffff', 1.0 ),
			'short hex'              => array( '#fff', '#000', 21.0 ),
		);
	}

	/**
	 * The contrast ratio matches the reference value.
	 *
	 * @param string $first    First color.
	 * @param string $second   Second color.
	 * @param float  $expected Reference ratio.
	 * @return void
	 */
	#[DataProvider( 'known_ratios' )]
	public function test_contrast_ratio_matches_reference( string $first, string $second, float $expected ): void {
		$this->assertEqualsWithDelta( $expected, Color::contrast_ratio( $first, $second ), self::RATIO_DELTA );
	}

	/**
	 * The order of the arguments does not matter.
	 *
	 * @param string $first  First color.
	 * @param string $second Second color.
	 * @return void
	 */
	#[DataProvider( 'known_ratios' )]
	public function test_contrast_ratio_is_symmetric( string $first, string $second ): void {
		$this->assertSame( Color::contrast_ratio( $first, $second ), Color::contrast_ratio( $second, $first ) );
	}

	/**
	 * Backgrounds and the text color with the higher contrast.
	 *
	 * #777777: WebAIM gives 4.48:1 against white, so L + 0.05 = 1.05 / 4.48
	 * ≈ 0.234 and the ratio against black is 0.234 / 0.05 ≈ 4.69, higher.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function best_text_colors(): array {
		return array(
			'yellow #eeee22' => array( '#eeee22', Color::BLACK ),
			'white'          => array( '#ffffff', Color::BLACK ),
			'wp grey'        => array( '#f0f0f1', Color::BLACK ),
			'mid grey'       => array( '#777777', Color::BLACK ),
			'black'          => array( '#000000', Color::WHITE ),
			'near black'     => array( '#111111', Color::WHITE ),
			'dark grey'      => array( '#1e1e1e', Color::WHITE ),
			'navy'           => array( '#000080', Color::WHITE ),
		);
	}

	/**
	 * Black or white is chosen by the higher contrast.
	 *
	 * @param string $background Background color.
	 * @param string $expected   Expected text color.
	 * @return void
	 */
	#[DataProvider( 'best_text_colors' )]
	public function test_best_text_color( string $background, string $expected ): void {
		$this->assertSame( $expected, Color::best_text_color( $background ) );
	}

	/**
	 * Black on white at the strongest muting (0.4 · 255 = 102 = 0x66) is
	 * #666666, which WebAIM rates 5.74:1 against white, so it is kept.
	 *
	 * @return void
	 */
	public function test_muted_text_color_uses_strongest_muting_when_possible(): void {
		$this->assertSame( '#666666', Color::muted_text_color( '#000000', '#ffffff' ) );
	}

	/**
	 * #767676 on white is 4.54:1; any muting toward white is lighter than
	 * #777777 (4.48:1), so there is no room and the full color is kept.
	 *
	 * @return void
	 */
	public function test_muted_text_color_without_room_returns_text_color(): void {
		$this->assertSame( '#767676', Color::muted_text_color( '#767676', '#ffffff' ) );
	}

	/**
	 * A text color that already fails the minimum is returned unchanged.
	 *
	 * @return void
	 */
	public function test_muted_text_color_with_insufficient_text_returns_text_color(): void {
		$this->assertSame( '#aaaaaa', Color::muted_text_color( '#aaaaaa', '#ffffff' ) );
	}

	/**
	 * A custom minimum is respected: 21:1 leaves no room for black on white.
	 *
	 * @return void
	 */
	public function test_muted_text_color_respects_custom_minimum(): void {
		$this->assertSame( '#000000', Color::muted_text_color( '#000000', '#ffffff', 21.0 ) );
	}

	/**
	 * A short text color is returned in long form.
	 *
	 * @return void
	 */
	public function test_muted_text_color_returns_long_hex(): void {
		$this->assertSame( '#000000', Color::muted_text_color( '#000', '#fff', 21.0 ) );
	}

	/**
	 * Box backgrounds as the plugin uses them.
	 *
	 * @return array<string, array{string}>
	 */
	public static function box_backgrounds(): array {
		return array(
			'white'    => array( '#ffffff' ),
			'wp grey'  => array( '#f0f0f1' ),
			'yellow'   => array( '#eeee22' ),
			'wp blue'  => array( '#3858e9' ),
			'mid grey' => array( '#777777' ),
			'dark'     => array( '#1e1e1e' ),
			'black'    => array( '#000000' ),
			'red'      => array( '#ff0000' ),
		);
	}

	/**
	 * With the best text color (always at least √21 ≈ 4.58:1), the muted
	 * color keeps 4.5:1 and is muted no further than MUTE_MAX allows.
	 *
	 * @param string $background Background color.
	 * @return void
	 */
	#[DataProvider( 'box_backgrounds' )]
	public function test_muted_text_color_keeps_contrast_and_limit( string $background ): void {
		$text  = (string) Color::best_text_color( $background );
		$muted = (string) Color::muted_text_color( $text, $background );

		$this->assertGreaterThanOrEqual( 4.5, Color::contrast_ratio( $muted, $background ) );

		$text_rgb       = $this->hex_to_channels( $text );
		$background_rgb = $this->hex_to_channels( $background );
		$muted_rgb      = $this->hex_to_channels( $muted );

		foreach ( array( 0, 1, 2 ) as $i ) {
			$limit = $text_rgb[ $i ] + ( $background_rgb[ $i ] - $text_rgb[ $i ] ) * 0.4;
			$low   = min( $text_rgb[ $i ], $limit ) - 1;
			$high  = max( $text_rgb[ $i ], $limit ) + 1;

			$this->assertGreaterThanOrEqual( $low, $muted_rgb[ $i ], "Channel $i muted too far." );
			$this->assertLessThanOrEqual( $high, $muted_rgb[ $i ], "Channel $i muted too far." );
		}
	}

	/**
	 * Mixing cases.
	 *
	 * @return array<string, array{string, string, float, string}>
	 */
	public static function mixes(): array {
		return array(
			'amount 0'           => array( '#000000', '#ffffff', 0.0, '#000000' ),
			'amount 1'           => array( '#000000', '#ffffff', 1.0, '#ffffff' ),
			'half rounds up'     => array( '#000000', '#ffffff', 0.5, '#808080' ),
			'below 0 is clamped' => array( '#000000', '#ffffff', -0.5, '#000000' ),
			'above 1 is clamped' => array( '#000000', '#ffffff', 1.5, '#ffffff' ),
			'short hex'          => array( '#000', '#fff', 1.0, '#ffffff' ),
			'uppercase'          => array( '#AABBCC', '#000000', 0.0, '#aabbcc' ),
		);
	}

	/**
	 * Mixing is linear in RGB and clamps the amount.
	 *
	 * @param string $from     Color at amount 0.
	 * @param string $to       Color at amount 1.
	 * @param float  $amount   Share of $to.
	 * @param string $expected Expected color.
	 * @return void
	 */
	#[DataProvider( 'mixes' )]
	public function test_mix( string $from, string $to, float $amount, string $expected ): void {
		$this->assertSame( $expected, Color::mix( $from, $to, $amount ) );
	}

	/**
	 * Hex values and their channels.
	 *
	 * @return array<string, array{string, array{int, int, int}}>
	 */
	public static function hex_channels(): array {
		return array(
			'black'           => array( '#000000', array( 0, 0, 0 ) ),
			'white'           => array( '#ffffff', array( 255, 255, 255 ) ),
			'long'            => array( '#aabbcc', array( 170, 187, 204 ) ),
			'short'           => array( '#fff', array( 255, 255, 255 ) ),
			'short no hash'   => array( 'fff', array( 255, 255, 255 ) ),
			'short uppercase' => array( '#FFF', array( 255, 255, 255 ) ),
			'whitespace'      => array( ' #abc ', array( 170, 187, 204 ) ),
		);
	}

	/**
	 * Hex values are parsed into channels.
	 *
	 * @param string             $hex      Hex color.
	 * @param array{int,int,int} $expected Expected channels.
	 * @return void
	 */
	#[DataProvider( 'hex_channels' )]
	public function test_to_rgb( string $hex, array $expected ): void {
		$this->assertSame( $expected, Color::to_rgb( $hex ) );
	}

	/**
	 * Channels and their hex value.
	 *
	 * @return array<string, array{array{int|float, int|float, int|float}, string}>
	 */
	public static function channel_hexes(): array {
		return array(
			'black'     => array( array( 0, 0, 0 ), '#000000' ),
			'white'     => array( array( 255, 255, 255 ), '#ffffff' ),
			'lowercase' => array( array( 170, 187, 204 ), '#aabbcc' ),
			'padded'    => array( array( 1, 2, 3 ), '#010203' ),
			'clamped'   => array( array( -10, 300, 0 ), '#00ff00' ),
			'rounded'   => array( array( 0.4, 0.5, 254.6 ), '#0001ff' ),
		);
	}

	/**
	 * Channels are rounded, clamped and formatted as lowercase #rrggbb.
	 *
	 * @param array{int|float, int|float, int|float} $rgb      Channels.
	 * @param string                                 $expected Expected hex.
	 * @return void
	 */
	#[DataProvider( 'channel_hexes' )]
	public function test_to_hex( array $rgb, string $expected ): void {
		$this->assertSame( $expected, Color::to_hex( $rgb ) );
	}

	/**
	 * Invalid hex values.
	 *
	 * @return array<string, array{string}>
	 */
	public static function invalid_hexes(): array {
		return array(
			'empty'         => array( '' ),
			'hash only'     => array( '#' ),
			'two digits'    => array( '#ff' ),
			'four digits'   => array( '#ffff' ),
			'seven digits'  => array( '#fffffff' ),
			'not hex short' => array( 'ggg' ),
			'color name'    => array( 'red' ),
			'not hex long'  => array( '#12345g' ),
		);
	}

	/**
	 * Parsing and luminance return null for invalid input.
	 *
	 * @param string $invalid Invalid color.
	 * @return void
	 */
	#[DataProvider( 'invalid_hexes' )]
	public function test_invalid_input_returns_null_for_single_color_functions( string $invalid ): void {
		$this->assertNull( Color::to_rgb( $invalid ) );
		$this->assertNull( Color::relative_luminance( $invalid ) );
		$this->assertNull( Color::best_text_color( $invalid ) );
	}

	/**
	 * Two-color functions return null when either side is invalid.
	 *
	 * @param string $invalid Invalid color.
	 * @return void
	 */
	#[DataProvider( 'invalid_hexes' )]
	public function test_invalid_input_returns_null_for_pair_functions( string $invalid ): void {
		$this->assertNull( Color::contrast_ratio( $invalid, '#ffffff' ) );
		$this->assertNull( Color::contrast_ratio( '#ffffff', $invalid ) );
		$this->assertNull( Color::mix( $invalid, '#ffffff', 0.5 ) );
		$this->assertNull( Color::mix( '#ffffff', $invalid, 0.5 ) );
		$this->assertNull( Color::muted_text_color( $invalid, '#ffffff' ) );
		$this->assertNull( Color::muted_text_color( '#000000', $invalid ) );
	}

	/**
	 * Parses #rrggbb independently of Color::to_rgb().
	 *
	 * @param string $hex Long hex color.
	 * @return array{int, int, int}
	 */
	private function hex_to_channels( string $hex ): array {
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $hex );

		return array(
			(int) hexdec( substr( $hex, 1, 2 ) ),
			(int) hexdec( substr( $hex, 3, 2 ) ),
			(int) hexdec( substr( $hex, 5, 2 ) ),
		);
	}
}
