<?php
/**
 * Tests for the derived colors.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding\Tests;

use HejChris\LoginBranding\Color;
use HejChris\LoginBranding\ContrastCheck;
use HejChris\LoginBranding\DerivedColors;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for DerivedColors.
 */
#[CoversClass( DerivedColors::class )]
#[UsesClass( Color::class )]
#[UsesClass( ContrastCheck::class )]
final class DerivedColorsTest extends TestCase {

	/**
	 * Without colors, or with page colors other than the text color, nothing is derived.
	 *
	 * @return void
	 */
	public function test_nothing_to_derive(): void {
		$this->assertSame( array(), DerivedColors::from( array() ) );
		$this->assertSame(
			array(),
			DerivedColors::from(
				array(
					'background_color' => '#1e2a38',
					'link_color'       => '#ffd166',
				)
			)
		);
	}

	/**
	 * Light page text without a box background: the white WordPress box gets
	 * the WordPress text color (#3c434a, wp-admin/css/login.css). No label or
	 * border color, so both keep the WordPress look.
	 *
	 * @return void
	 */
	public function test_light_page_text_without_box_background_keeps_wordpress_text_in_boxes(): void {
		$this->assertSame(
			array( 'box_text' => '#3c434a' ),
			DerivedColors::from(
				array(
					'background_color' => '#1e2a38',
					'text_color'       => '#ffffff',
				)
			)
		);
	}

	/**
	 * Steps of the box text color chain.
	 *
	 * @return array<string, array{array<string, string>, string}>
	 */
	public static function box_texts(): array {
		return array(
			'own color before automatic color' => array(
				array(
					'text_color'     => '#ffffff',
					'box_background' => '#f8f9fa',
					'box_text_color' => '#1e2a38',
				),
				'#1e2a38',
			),
			'own color before WordPress color' => array(
				array(
					'text_color'     => '#ffffff',
					'box_text_color' => '#1e2a38',
				),
				'#1e2a38',
			),
			'own color alone'                  => array( array( 'box_text_color' => '#1e2a38' ), '#1e2a38' ),
			'automatic on a light box'         => array(
				array(
					'text_color'     => '#ffffff',
					'box_background' => '#f8f9fa',
				),
				'#000000',
			),
			'automatic on a dark box'          => array(
				array(
					'text_color'     => '#000000',
					'box_background' => '#1e1e1e',
				),
				'#ffffff',
			),
		);
	}

	/**
	 * The own color wins, then black or white by box background.
	 *
	 * @param array<string, string> $colors   Resolved colors.
	 * @param string                $expected Expected box text color.
	 * @return void
	 */
	#[DataProvider( 'box_texts' )]
	public function test_box_text_chain( array $colors, string $expected ): void {
		$this->assertSame( $expected, DerivedColors::from( $colors )['box_text'] ?? null );
	}

	/**
	 * Label and border follow the own text color: black would give #666666
	 * and #d9d9d9 on white. Blue #0000ff mixed 40 % toward white is #6666ff
	 * (4.4:1), too light, so the label is muted 35 % (#5959ff).
	 *
	 * @return void
	 */
	public function test_label_and_border_follow_own_text_color(): void {
		$this->assertSame(
			array(
				'box_text'   => '#0000ff',
				'box_label'  => '#5959ff',
				'box_border' => '#d9d9ff',
			),
			DerivedColors::from(
				array(
					'box_background' => '#ffffff',
					'box_text_color' => '#0000ff',
				)
			)
		);
	}

	/**
	 * Without a box background the label is muted against the white WordPress
	 * form, and the WordPress border stays.
	 *
	 * @return void
	 */
	public function test_own_text_color_without_box_background(): void {
		$derived = DerivedColors::from( array( 'box_text_color' => '#000000' ) );

		$this->assertSame(
			array(
				'box_text'  => '#000000',
				'box_label' => '#666666',
			),
			$derived
		);
	}

	/**
	 * Own text colors that leave no room for muting on white: #767676
	 * (4.54:1) just passes, #999999 (2.85:1) already fails by itself.
	 *
	 * @return array<string, array{string}>
	 */
	public static function unmutable_texts(): array {
		return array(
			'just above the minimum' => array( '#767676' ),
			'below the minimum'      => array( '#999999' ),
		);
	}

	/**
	 * The label uses the full text color when muting would cost the contrast.
	 *
	 * @param string $text Own box text color.
	 * @return void
	 */
	#[DataProvider( 'unmutable_texts' )]
	public function test_label_is_not_muted_without_contrast_reserve( string $text ): void {
		$this->assertSame( $text, DerivedColors::from( array( 'box_text_color' => $text ) )['box_label'] ?? null );
	}

	/**
	 * Accent colors are derived independently of the box.
	 *
	 * @return void
	 */
	public function test_accent_colors(): void {
		$this->assertSame(
			array(
				'accent_text'       => '#000000',
				'accent_hover'      => '#d9d9d9',
				'accent_hover_text' => '#000000',
			),
			DerivedColors::from( array( 'accent_color' => '#ffffff' ) )
		);
	}

	/**
	 * Accent colors around the 3:1 minimum on the white input field.
	 *
	 * @return array<string, array{string, string|null}>
	 */
	public static function accents_on_input(): array {
		return array(
			'yellow, 1.5:1'       => array( '#ffcc00', null ),
			'just below, 2.99:1'  => array( '#959595', null ),
			'just above, 3.03:1'  => array( '#949494', '#949494' ),
			'WordPress blue, 5:1' => array( '#2271b1', '#2271b1' ),
		);
	}

	/**
	 * The accent color is used on the input field only with enough contrast to
	 * its white background. The box background makes no difference.
	 *
	 * @param string      $accent   Accent color.
	 * @param string|null $expected Expected color, null when it must be omitted.
	 * @return void
	 */
	#[DataProvider( 'accents_on_input' )]
	public function test_accent_on_input( string $accent, ?string $expected ): void {
		foreach ( array( array(), array( 'box_background' => '#000000' ), array( 'box_background' => '#ffffff' ) ) as $box ) {
			$derived = DerivedColors::from( $box + array( 'accent_color' => $accent ) );

			$this->assertSame( $expected, $derived['accent_on_input'] ?? null );
			$this->assertSame( null !== $expected, array_key_exists( 'accent_on_input', $derived ) );
		}
	}
}
