<?php
/**
 * The Memorial Wall's hidden empty message stays hidden (#183).
 *
 * The empty message and its Clear Filters link are always printed, and
 * hidden with the `hidden` attribute while they don't apply. The link is
 * styled as a theme button (`wp-element-button`), and a theme that gives
 * buttons a display would override the browser's own [hidden] rule.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MemorialWallEmptyStateCssTest extends TestCase {

	/**
	 * The declarations of every rule whose selector list includes $selector.
	 */
	private function rules_including( string $selector ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a unit test; WordPress isn't loaded.
		$css = (string) file_get_contents( __DIR__ . '/../../blocks/memorial-wall/style.css' );
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		// A selector list, then declarations; rules inside @media match too.
		preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $css, $m, PREG_SET_ORDER );

		$found = [];
		foreach ( $m as [ , $selectors, $declarations ] ) {
			if ( in_array( $selector, array_map( 'trim', explode( ',', $selectors ) ), true ) ) {
				$found[] = $declarations;
			}
		}
		return implode( "\n", $found );
	}

	public function test_the_hidden_clear_filters_link_stays_hidden(): void {
		$this->assertMatchesRegularExpression( '#\bdisplay:\s*none\s*;#', $this->rules_including( '.sd-empty-state .sd-clear-filters[hidden]' ) );
	}

	public function test_the_hidden_empty_message_stays_hidden(): void {
		$this->assertMatchesRegularExpression( '#\bdisplay:\s*none\s*;#', $this->rules_including( '.sd-empty-state[hidden]' ) );
	}
}
