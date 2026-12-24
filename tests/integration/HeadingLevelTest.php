<?php
/**
 * Campaign Card, Campaign Progress, Memorial Wall and Members Wall print
 * their headings at the level the block is set to, H2 by default (#173).
 *
 * They always printed H3, so under a page title the heading outline skipped
 * a level.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_Interactivity_API;
use WP_UnitTestCase;

use function Starter_Shelter\Abilities\Memberships\create;

final class HeadingLevelTest extends WP_UnitTestCase {

	/** Each block, and the class of the heading it prints. */
	private const BLOCKS = [
		'campaign-card'     => 'sd-campaign-name',
		'campaign-progress' => 'sd-campaign-title',
		'memorial-wall'     => 'sd-memorial-name',
		'members-wall'      => 'sd-mw-tier-title',
	];

	private int $campaign = 0;

	public function set_up(): void {
		parent::set_up();
		foreach ( [ 'memberships', 'memorials' ] as $file ) {
			require_once dirname( __DIR__, 2 ) . "/includes/abilities/$file.php";
		}

		$term           = wp_insert_term( 'Winter Warmth', 'skdon_campaign' );
		$this->campaign = (int) $term['term_id'];
		update_term_meta( $this->campaign, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $this->campaign, '_skdon_goal', 1000 );

		foreach ( [ 'Biscuit', 'Grandma Rose' ] as $name ) {
			\Starter_Shelter\Abilities\Memorials\create(
				[
					'honoree_name'    => $name,
					'memorial_type'   => 'Biscuit' === $name ? 'pet' : 'person',
					'dedication_type' => 'memory',
					'donation_date'   => '2026-03-01 10:00:00',
					'tribute_message' => 'Always remembered.',
					'amount'          => 25,
					'donor_name'      => 'Sam Lee',
					'donor_email'     => 'sam@example.org',
				]
			);
		}

		create(
			[
				'donor_email'     => 'member@example.test',
				'donor_name'      => 'Wall Member',
				'membership_type' => 'individual',
				'tier'            => 'donor',
				'amount'          => 250,
				'date'            => '2026-01-15',
			]
		);
	}

	/**
	 * The block, rendered with these attributes.
	 *
	 * @param array<string, mixed> $attributes The block's attributes.
	 */
	private function render( string $block, array $attributes ): string {
		if ( str_starts_with( $block, 'campaign-' ) ) {
			$attributes['campaignId'] = $this->campaign;
		}
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		return do_blocks( '<!-- wp:shelter-donations/' . $block . ' ' . wp_json_encode( (object) $attributes ) . ' /-->' );
	}

	/**
	 * Each heading carrying the class: its opening and closing tag names.
	 *
	 * @return list<array{string, string}>
	 */
	private static function headings( string $html, string $class_name ): array {
		preg_match_all( '/<(h[1-6])\b[^>]*\bclass="(?:[^"]*\s)?' . preg_quote( $class_name, '/' ) . '(?:\s[^"]*)?"[^>]*>.*?<\/(h[1-6])>/s', $html, $m, PREG_SET_ORDER );
		return array_map( static fn ( array $found ): array => [ $found[1], $found[2] ], $m );
	}

	public function test_each_block_prints_its_heading_at_the_level_it_is_set_to(): void {
		foreach ( self::BLOCKS as $block => $class_name ) {
			foreach ( [ null, 2, 3, 4, 5, 6 ] as $level ) {
				$tag      = 'h' . ( $level ?? 2 );
				$label    = $block . ( null === $level ? ', no setting' : ", level $level" );
				$headings = self::headings( $this->render( $block, null === $level ? [] : [ 'headingLevel' => $level ] ), $class_name );

				$this->assertNotEmpty( $headings, "$label printed its heading" );
				$this->assertSame( array_fill( 0, count( $headings ), [ $tag, $tag ] ), $headings, "$label: every heading opens and closes as $tag" );
			}
		}
	}

	public function test_memorial_walls_script_template_uses_the_same_level(): void {
		$html = $this->render( 'memorial-wall', [ 'headingLevel' => 4 ] );

		$this->assertSame( 1, preg_match( '/<template\b.*?<\/template>/s', $html, $template ), 'The wall prints the template its script copies' );
		$this->assertSame( [ [ 'h4', 'h4' ] ], self::headings( $template[0], 'sd-memorial-name' ) );
		$this->assertCount( 2, self::headings( str_replace( $template[0], '', $html ), 'sd-memorial-name' ), 'And both memorial cards it printed' );
	}

	public function test_a_level_wordpress_rejects_prints_h2(): void {
		foreach ( [ 1, 7, 0, 'h3', 'three' ] as $level ) {
			foreach ( self::BLOCKS as $block => $class_name ) {
				$headings = self::headings( $this->render( $block, [ 'headingLevel' => $level ] ), $class_name );
				$this->assertNotEmpty( $headings, "$block printed its heading" );
				$this->assertSame( [ 'h2', 'h2' ], $headings[0], "$block with headingLevel " . wp_json_encode( $level ) );
			}
		}
	}

	public function test_a_level_saved_as_a_decimal_keeps_its_level(): void {
		foreach ( self::BLOCKS as $block => $class_name ) {
			$markup   = '<!-- wp:shelter-donations/' . $block . ' {"headingLevel":4.0' . ( str_starts_with( $block, 'campaign-' ) ? ',"campaignId":' . $this->campaign : '' ) . '} /-->';
			$headings = self::headings( do_blocks( $markup ), $class_name );
			$this->assertNotEmpty( $headings, "$block printed its heading" );
			$this->assertSame( [ 'h4', 'h4' ], $headings[0], $block );
		}
	}

	public function test_hidden_headings_stay_hidden(): void {
		$this->assertSame( [], self::headings( $this->render( 'campaign-progress', [ 'showTitle' => false, 'headingLevel' => 4 ] ), 'sd-campaign-title' ) );
		$this->assertSame( [], self::headings( $this->render( 'members-wall', [ 'groupByTier' => false, 'headingLevel' => 4 ] ), 'sd-mw-tier-title' ) );
	}

	public function test_each_block_offers_the_setting(): void {
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$dir  = dirname( __DIR__, 2 ) . "/blocks/$block";
			$json = json_decode( (string) file_get_contents( "$dir/block.json" ), true );

			$this->assertSame(
				[
					'type'    => 'integer',
					'default' => 2,
					'enum'    => [ 2, 3, 4, 5, 6 ],
				],
				$json['attributes']['headingLevel'] ?? null,
				"$block declares headingLevel"
			);
			$this->assertMatchesRegularExpression( '/headingLevel: parseInt\( value, 10 \)/', (string) file_get_contents( "$dir/edit.js" ), "$block's settings can change it" );
		}
	}
}
