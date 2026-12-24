<?php
/**
 * Campaign Card and Campaign Progress keep their text readable (#157).
 *
 * Both blocks drew text in the progress color and put white text on it. The
 * default green, #059669, reads at 3.8:1 either way, and a light color a
 * shelter picks made the Donate button and the bar's label unreadable. Now
 * the figures stay in the text color, and the text on the bar color is
 * white or black, whichever reaches 4.5:1, on the color and on its hover
 * shade alike.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

use function Starter_Shelter\Helpers\text_on_color;

final class CampaignProgressContrastTest extends WP_UnitTestCase {

	private int $campaign_id;

	public function set_up(): void {
		parent::set_up();
		$term              = wp_insert_term( 'Winter Warmth', 'skdon_campaign' );
		$this->campaign_id = (int) $term['term_id'];
		update_term_meta( $this->campaign_id, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $this->campaign_id, '_skdon_goal', 1000 );
	}

	/**
	 * The style attribute of the first element with the class.
	 */
	private function style_of( string $block, array $attributes, string $class ): string {
		$attributes['campaignId'] = $this->campaign_id;
		$tags                     = new WP_HTML_Tag_Processor( do_blocks( '<!-- wp:shelter-donations/' . $block . ' ' . wp_json_encode( $attributes ) . ' /-->' ) );
		$this->assertTrue( $tags->next_tag( [ 'class_name' => $class ] ), "$block has no .$class." );
		return (string) $tags->get_attribute( 'style' );
	}

	/**
	 * @return array<string, array{0: array<string, string>, 1: string, 2: string}>
	 */
	public function bar_colors(): array {
		return [
			'the default green takes black' => [ [], '#000', '#fff' ],
			'a dark color takes white'      => [ [ 'progressBarColor' => '#1e3a8a' ], '#fff', '#000' ],
			'a light color takes black'     => [ [ 'progressBarColor' => '#facc15' ], '#000', '#fff' ],
		];
	}

	/**
	 * @dataProvider bar_colors
	 *
	 * @param array<string, string> $attributes The block's attributes.
	 * @param string                $on         The text color expected.
	 * @param string                $away       The hover shade's other color.
	 */
	public function test_the_text_on_the_bar_is_chosen_for_its_color( array $attributes, string $on, string $away ): void {
		$card = $this->style_of( 'campaign-card', $attributes, 'sd-campaign-card' );
		$this->assertStringContainsString( "--sd-on-progress: $on", $card );
		$this->assertStringContainsString( "--sd-progress-away: $away", $card );

		// WordPress rewrites the bar's style without spaces when it works out
		// the width on the server (#172).
		$fill = $this->style_of( 'campaign-progress', $attributes, 'sd-progress-fill' );
		$this->assertMatchesRegularExpression( '/--sd-on-progress:\s*' . preg_quote( $on, '/' ) . ';/', $fill );
	}

	public function test_the_chosen_text_reads_on_every_color_and_its_hover_shade(): void {
		$failures = [];
		for ( $r = 0; $r <= 255; $r += 17 ) {
			for ( $g = 0; $g <= 255; $g += 17 ) {
				for ( $b = 0; $b <= 255; $b += 17 ) {
					$color = [ $r, $g, $b ];
					$hex   = sprintf( '#%02x%02x%02x', $r, $g, $b );
					$text  = text_on_color( $hex );
					$on    = '#fff' === $text['on'] ? [ 255, 255, 255 ] : [ 0, 0, 0 ];
					$away  = '#fff' === $text['away'] ? [ 255, 255, 255 ] : [ 0, 0, 0 ];
					// The hover shade, as color-mix(in srgb, color, away 10%) draws it.
					$hover = array_map( static fn( int $c, int $a ): float => $c * 0.9 + $a * 0.1, $color, $away );

					if ( $this->contrast( $on, $color ) < 4.5 || $this->contrast( $on, $hover ) < 4.5 ) {
						$failures[] = $hex;
					}
				}
			}
		}
		$this->assertSame( [], $failures );
	}

	public function test_no_text_is_drawn_in_the_bar_color(): void {
		foreach ( [ 'campaign-card', 'campaign-progress' ] as $block ) {
			$css = (string) file_get_contents( dirname( __DIR__, 2 ) . "/blocks/$block/style.css" );
			$this->assertDoesNotMatchRegularExpression( '/(?<![-\w])color\s*:\s*var\(--sd-progress-color\)/', $css, "$block draws text in the bar color." );
			$this->assertDoesNotMatchRegularExpression( '/(?<![-\w])color\s*:\s*(#fff\b|#ffffff\b|white\b)/i', $css, "$block puts fixed white text on the bar color." );
		}
	}

	public function test_text_on_the_bar_color_uses_the_color_chosen_for_it(): void {
		$card = (string) file_get_contents( dirname( __DIR__, 2 ) . '/blocks/campaign-card/style.css' );
		$this->assertMatchesRegularExpression( '/\.sd-donate-button\s*\{[^}]*(?<![-\w])color:\s*var\(--sd-on-progress\)/', $card );
		$this->assertMatchesRegularExpression( '/\.sd-donate-button:hover\s*\{[^}]*var\(--sd-progress-away\)/', $card );

		$bar = (string) file_get_contents( dirname( __DIR__, 2 ) . '/blocks/campaign-progress/style.css' );
		$this->assertMatchesRegularExpression( '/\.sd-progress-label\s*\{[^}]*(?<![-\w])color:\s*var\(--sd-on-progress\)/', $bar );
	}

	/**
	 * WCAG contrast between two sRGB colors.
	 *
	 * @param array<int, float|int> $first  The first color.
	 * @param array<int, float|int> $second The second color.
	 */
	private function contrast( array $first, array $second ): float {
		$luminance = static function ( array $color ): float {
			$linear = array_map(
				static function ( $channel ): float {
					$c = $channel / 255;
					return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
				},
				$color
			);
			return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
		};
		$a = $luminance( $first );
		$b = $luminance( $second );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}
}
