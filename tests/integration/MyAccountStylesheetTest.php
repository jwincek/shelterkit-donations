<?php
/**
 * The My Account screens' stylesheet follows the theme (#166).
 *
 * The screens' styles were inline, with fixed light panels and greys:
 * on a dark style the theme's light text sat on #f8f8f8 at 1.5:1, and the
 * active sub-navigation link was #1e1e1e on the dark page at 1.0:1. The
 * rules also restyled any block on the page that shares a class name,
 * such as .sd-stat-value or .sd-candle-flame.
 *
 * assets/css/my-account.css reads the blocks' tokens instead; whether its
 * colors are tokens is checked with the block stylesheets in
 * ThemeColorTokensTest. This test checks what is particular to it.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_UnitTestCase;

final class MyAccountStylesheetTest extends WP_UnitTestCase {

	private const SCOPE = '.woocommerce-MyAccount-content';

	/** The stylesheet without comments. */
	private function css(): string {
		$path = STARTER_SHELTER_PATH . 'assets/css/my-account.css';
		$this->assertFileExists( $path );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a stylesheet inside this plugin.
		return (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $path ) );
	}

	/**
	 * Every selector starts at WooCommerce's account content, so the class
	 * names the screens share with the blocks style only the screens.
	 */
	public function test_every_rule_is_scoped_to_the_account_content(): void {
		preg_match_all( '/([^{}]+)\{[^{}]*\}/', $this->css(), $m );
		$this->assertGreaterThan( 50, count( $m[1] ) );
		foreach ( $m[1] as $selector_list ) {
			foreach ( explode( ',', $selector_list ) as $selector ) {
				$this->assertStringStartsWith( self::SCOPE . ' ', trim( $selector ), trim( $selector ) );
			}
		}
	}

	/**
	 * Text is the theme's own color, a token, or a fixed color beside its
	 * own fixed background, as the memorial type badge is.
	 */
	public function test_text_colors_follow_the_theme(): void {
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $this->css(), $rules, PREG_SET_ORDER );
		$checked = 0;
		foreach ( $rules as [ , $selector, $body ] ) {
			if ( ! preg_match( '/(?:^|;)\s*color:\s*([^;]+)/', $body, $color ) ) {
				continue;
			}
			++$checked;
			$value = trim( $color[1] );
			if ( preg_match( '/^#[0-9a-f]{3,6}$/i', $value ) ) {
				$this->assertMatchesRegularExpression( '/(?:^|;)\s*background:\s*#[0-9a-f]{3,6}\s*(?:;|$)/i', $body, trim( $selector ) . ' sets a fixed text color without its own background' );
				continue;
			}
			$this->assertMatchesRegularExpression( '/^(?:inherit|var\(--sd-[a-z-]+\))$/', $value, trim( $selector ) );
		}
		$this->assertGreaterThan( 10, $checked );
	}

	/** The panels are shares of the text color, so they stay dark on a dark style. */
	public function test_no_panel_is_a_fixed_light_color(): void {
		preg_match_all( '/(?:^|[;{])\s*background(?:-color)?:\s*([^;}]+)/', $this->css(), $m );
		foreach ( $m[1] as $value ) {
			$value = trim( $value );
			if ( '#f5ebe9' === strtolower( $value ) ) {
				continue; // The memorial type badge, with its own text.
			}
			$this->assertDoesNotMatchRegularExpression( '/^#|^rgb|^white$/i', $value, "A fixed background: {$value}" );
		}
	}

	/**
	 * Cancel's red follows the theme's text, so it can't sit on the light
	 * grey face a block theme leaves on the screen's buttons: on a dark
	 * style it read 2.7:1 there. It is outlined on the panel instead.
	 */
	public function test_cancel_button_is_outlined_on_the_panel(): void {
		$this->assertMatchesRegularExpression( '/' . preg_quote( self::SCOPE, '/' ) . ' \.sd-cancel-btn \{[^}]*\bbackground:\s*transparent\s*;[^}]*\bborder:\s*1px solid currentcolor\s*;/', $this->css() );
	}

	/**
	 * The expiring tint stays faint: at 15% the panel pulled its own text
	 * below 4.5:1 on dark styles, the theme's body text included.
	 */
	public function test_expiring_tint_stays_faint(): void {
		preg_match_all( '/\.sd-expiring \{[^}]*\bbackground:\s*color-mix\(in srgb, #f0c33c (\d+)%, transparent\)/', $this->css(), $m );
		$this->assertCount( 2, $m[1], 'The expiring panel and card' );
		foreach ( $m[1] as $share ) {
			$this->assertLessThanOrEqual( 6, (int) $share );
		}
	}
}
