<?php
/**
 * Tests for the contrast checks.
 *
 * Ratios come from the WebAIM contrast checker or, for the WordPress
 * defaults, from a WCAG 2.1 estimate far away from the threshold.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding\Tests;

use HejChris\LoginBranding\Color;
use HejChris\LoginBranding\ContrastCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for ContrastCheck.
 */
#[CoversClass( ContrastCheck::class )]
#[UsesClass( Color::class )]
final class ContrastCheckTest extends TestCase {

	/**
	 * Tolerance for ratios; WebAIM rounds to two decimals.
	 */
	private const RATIO_DELTA = 0.01;

	/**
	 * Nothing set gives no hints.
	 *
	 * @return void
	 */
	public function test_nothing_set_gives_no_hints(): void {
		$this->assertSame( array(), ContrastCheck::check( array() ) );
	}

	/**
	 * Empty values count as not set.
	 *
	 * @return void
	 */
	public function test_empty_values_give_no_hints(): void {
		$this->assertSame(
			array(),
			ContrastCheck::check(
				array(
					'background_color' => '',
					'text_color'       => '',
					'link_color'       => '',
					'accent_color'     => '',
					'box_background'   => '',
				)
			)
		);
	}

	/**
	 * A dark page background fails against the default text (#3c434a, about
	 * 2.1:1 on black) and link (#50575e, about 2.9:1) colors. The hints go
	 * to the background field.
	 *
	 * @return void
	 */
	public function test_only_background_set_reports_at_background(): void {
		$results = ContrastCheck::check( array( 'background_color' => '#000000' ) );

		$this->assertCount( 2, $results );
		$this->assert_result( $results[0], 'background_color', 'text_color', Color::MIN_CONTRAST, false );
		$this->assert_result( $results[1], 'background_color', 'link_color', Color::MIN_CONTRAST, false );
	}

	/**
	 * A white page background passes against the default text and link colors.
	 *
	 * @return void
	 */
	public function test_only_light_background_set_gives_no_hints(): void {
		$this->assertSame( array(), ContrastCheck::check( array( 'background_color' => '#ffffff' ) ) );
	}

	/**
	 * A box background equal to the default accent (1:1) is reported at the box background.
	 *
	 * @return void
	 */
	public function test_only_box_background_set_reports_at_box_background(): void {
		$results = ContrastCheck::check( array( 'box_background' => ContrastCheck::DEFAULT_ACCENT ) );

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'box_background', 'accent_color', 3.0, false );
		$this->assertEqualsWithDelta( 1.0, $results[0]['ratio'], self::RATIO_DELTA );
	}

	/**
	 * White text on the default page background is reported at the text field.
	 *
	 * @return void
	 */
	public function test_foreground_set_reports_at_foreground(): void {
		$results = ContrastCheck::check( array( 'text_color' => '#ffffff' ) );

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'text_color', 'background_color', Color::MIN_CONTRAST, false );
	}

	/**
	 * #777777 on white (4.48:1) is just below 4.5:1.
	 *
	 * @return void
	 */
	public function test_text_just_below_minimum_is_reported(): void {
		$results = ContrastCheck::check(
			array(
				'background_color' => '#ffffff',
				'text_color'       => '#777777',
			)
		);

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'text_color', 'background_color', 4.5, true );
		$this->assertEqualsWithDelta( 4.48, $results[0]['ratio'], self::RATIO_DELTA );
	}

	/**
	 * #767676 on white (4.54:1) is just above 4.5:1.
	 *
	 * @return void
	 */
	public function test_text_just_above_minimum_is_not_reported(): void {
		$results = ContrastCheck::check(
			array(
				'background_color' => '#ffffff',
				'text_color'       => '#767676',
			)
		);

		$this->assertSame( array(), $results );
	}

	/**
	 * #959595 on white (2.99:1) is just below the 3:1 accent minimum.
	 *
	 * @return void
	 */
	public function test_accent_just_below_three_is_reported(): void {
		$results = ContrastCheck::check(
			array(
				'box_background' => '#ffffff',
				'accent_color'   => '#959595',
			)
		);

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'accent_color', 'box_background', 3.0, true );
		$this->assertEqualsWithDelta( 2.99, $results[0]['ratio'], self::RATIO_DELTA );
	}

	/**
	 * #949494 on white (3.03:1) passes for the accent, although below 4.5:1.
	 *
	 * @return void
	 */
	public function test_accent_just_above_three_is_not_reported(): void {
		$results = ContrastCheck::check(
			array(
				'box_background' => '#ffffff',
				'accent_color'   => '#949494',
			)
		);

		$this->assertSame( array(), $results );
	}

	/**
	 * The same #949494 (3.03:1) fails as a link color, where 4.5:1 applies.
	 *
	 * @return void
	 */
	public function test_three_to_one_applies_only_to_accent(): void {
		$results = ContrastCheck::check(
			array(
				'background_color' => '#ffffff',
				'link_color'       => '#949494',
			)
		);

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'link_color', 'background_color', 4.5, true );
	}

	/**
	 * Without a link color, a black background is checked against both
	 * defaults: link gray #50575e (2.87:1) and switcher button blue
	 * #3858e9 (3.74:1). The lower ratio is reported.
	 *
	 * @return void
	 */
	public function test_dark_background_reports_lower_link_default(): void {
		$results = ContrastCheck::check( array( 'background_color' => '#000000' ) );

		$this->assertCount( 2, $results );
		$this->assert_result( $results[1], 'background_color', 'link_color', Color::MIN_CONTRAST, false );
		$this->assertEqualsWithDelta( 2.87, $results[1]['ratio'], self::RATIO_DELTA );
	}

	/**
	 * On #d8d8d8 the link gray passes (5.14:1), but the switcher button blue
	 * fails (3.94:1). Without the button default this went unreported.
	 *
	 * @return void
	 */
	public function test_background_reports_switcher_button_default(): void {
		$results = ContrastCheck::check( array( 'background_color' => '#d8d8d8' ) );

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'background_color', 'link_color', Color::MIN_CONTRAST, false );
		$this->assertEqualsWithDelta( 3.94, $results[0]['ratio'], self::RATIO_DELTA );
	}

	/**
	 * A set link color colors the button too, so only it is checked:
	 * black on #d8d8d8 (14.6:1) passes, although the default blue would fail.
	 *
	 * @return void
	 */
	public function test_set_link_color_replaces_both_defaults(): void {
		$results = ContrastCheck::check(
			array(
				'background_color' => '#d8d8d8',
				'link_color'       => '#000000',
			)
		);

		$this->assertSame( array(), $results );
	}

	/**
	 * Without a box background, #767676 passes on the white form (4.54:1) but
	 * not on the light red error notice (#fcf0f0, about 4.08:1), which is
	 * reported as the deciding background.
	 *
	 * @return void
	 */
	public function test_box_text_is_checked_against_error_notice_default(): void {
		$on_white = Color::contrast_ratio( '#767676', ContrastCheck::DEFAULT_BOX );
		$results  = ContrastCheck::check( array( 'box_text_color' => '#767676' ) );

		$this->assertGreaterThanOrEqual( 4.5, $on_white );
		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'box_text_color', 'box_background', 4.5, false );
		$this->assertEqualsWithDelta( 4.08, $results[0]['ratio'], self::RATIO_DELTA );
		$this->assertSame( '#fcf0f0', $results[0]['background_default'] );
	}

	/**
	 * #777777 already fails on the white form (4.48:1). White is reported
	 * with its ratio, although the error notice would be lower still.
	 *
	 * @return void
	 */
	public function test_box_text_failing_on_white_reports_white(): void {
		$results = ContrastCheck::check( array( 'box_text_color' => '#777777' ) );

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'box_text_color', 'box_background', 4.5, false );
		$this->assertEqualsWithDelta( 4.48, $results[0]['ratio'], self::RATIO_DELTA );
		$this->assertSame( '#ffffff', $results[0]['background_default'] );
	}

	/**
	 * A set box background also colors the error notice, so only it is checked.
	 *
	 * @return void
	 */
	public function test_set_box_background_replaces_both_defaults(): void {
		$this->assertSame(
			array(),
			ContrastCheck::check(
				array(
					'box_background' => '#ffffff',
					'box_text_color' => '#767676',
				)
			)
		);
	}

	/**
	 * #777777 on a white box (4.48:1) is just below 4.5:1. The box background
	 * is set, so no default decided.
	 *
	 * @return void
	 */
	public function test_box_text_just_below_minimum_is_reported(): void {
		$results = ContrastCheck::check(
			array(
				'box_background' => '#ffffff',
				'box_text_color' => '#777777',
			)
		);

		$this->assertCount( 1, $results );
		$this->assert_result( $results[0], 'box_text_color', 'box_background', 4.5, true );
		$this->assertEqualsWithDelta( 4.48, $results[0]['ratio'], self::RATIO_DELTA );
		$this->assertNull( $results[0]['background_default'] );
	}

	/**
	 * Dark box text passes on both defaults.
	 *
	 * @return void
	 */
	public function test_dark_box_text_gives_no_hints(): void {
		$this->assertSame( array(), ContrastCheck::check( array( 'box_text_color' => '#1e2a38' ) ) );
	}

	/**
	 * Without an own box text color the text is chosen automatically and
	 * passes, so a black box gives no hint, although the WordPress text color
	 * would fail on it.
	 *
	 * @return void
	 */
	public function test_automatic_box_text_gives_no_hints(): void {
		$this->assertSame( array(), ContrastCheck::check( array( 'box_background' => '#000000' ) ) );
	}

	/**
	 * Several failures are reported in the order text, link, accent.
	 *
	 * @return void
	 */
	public function test_several_failures_keep_pair_order(): void {
		$results = ContrastCheck::check(
			array(
				'background_color' => '#ffffff',
				'text_color'       => '#777777',
				'link_color'       => '#959595',
				'accent_color'     => '#ffffff',
			)
		);

		$this->assertCount( 3, $results );
		$this->assert_result( $results[0], 'text_color', 'background_color', 4.5, true );
		$this->assert_result( $results[1], 'link_color', 'background_color', 4.5, true );
		$this->assert_result( $results[2], 'accent_color', 'box_background', 3.0, false );
	}

	/**
	 * Asserts one result apart from its ratio, which must be below the minimum.
	 *
	 * @param array<string, mixed> $result   Result entry.
	 * @param string               $field    Expected field.
	 * @param string               $pair     Expected pair field.
	 * @param float                $required Expected minimum.
	 * @param bool                 $pair_set Whether the pair field is set.
	 * @return void
	 */
	private function assert_result( array $result, string $field, string $pair, float $required, bool $pair_set ): void {
		$this->assertSame( $field, $result['field'] );
		$this->assertSame( $pair, $result['pair'] );
		$this->assertSame( $required, $result['required'] );
		$this->assertTrue( $result['field_set'] );
		$this->assertSame( $pair_set, $result['pair_set'] );
		$this->assertIsFloat( $result['ratio'] );
		$this->assertLessThan( $required, $result['ratio'] );
	}
}
