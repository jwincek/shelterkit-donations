<?php
/**
 * The Memorial Wall's loading overlay stays inside the wall (#174).
 *
 * The overlay has z-index 10. Without a stacking context of its own, the wall
 * let that level reach the page, so the overlay painted over a theme's open
 * menu dropdown (z-index 2) and a sticky header (z-index 10, earlier in the
 * page) while a filter request ran.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MemorialWallOverlayTest extends TestCase {

	private function css(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a unit test; WordPress isn't loaded.
		$css = (string) file_get_contents( __DIR__ . '/../../blocks/memorial-wall/style.css' );
		return (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	}

	/**
	 * The declarations of every rule whose selector list is exactly $selector.
	 */
	private function rules( string $selector ): string {
		preg_match_all( '#(?:^|\})\s*' . preg_quote( $selector, '#' ) . '\s*\{([^}]*)\}#', $this->css(), $m );
		return implode( "\n", $m[1] );
	}

	public function test_the_wall_is_its_own_stacking_context(): void {
		$this->assertMatchesRegularExpression( '#\bisolation:\s*isolate\s*;#', $this->rules( '.sd-memorial-wall' ) );
	}

	public function test_the_overlay_is_inside_the_wall_and_its_level_stays_low(): void {
		$overlay = $this->rules( '.sd-loading-overlay' );
		$this->assertMatchesRegularExpression( '#\bposition:\s*absolute\s*;#', $overlay );
		$this->assertSame( 1, preg_match( '#\bz-index:\s*(\d+)\s*;#', $overlay, $z ) );
		$this->assertLessThanOrEqual( 10, (int) $z[1], 'Above the cards, which need no more than this.' );
		$this->assertDoesNotMatchRegularExpression( '#\bposition:\s*fixed\b#', $overlay, 'Fixed would escape the wall\'s box.' );
	}
}
