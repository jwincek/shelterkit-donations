<?php
/**
 * The Memorial Wall tells its script which candles the visitor has lit (#119).
 *
 * The memorials store reads the visitor's lit candles from the
 * shelter-donations/candles namespace. That state was to be seeded by a
 * function hooked to `wp_interactivity_init`, an action nothing fires, so
 * the store always started empty: after a reload a lit candle showed unlit,
 * and clicking it put it out.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_Interactivity_API;
use WP_UnitTestCase;

final class MemorialWallCandlesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// State is page-wide and merges: start each test from a fresh page.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
	}

	public function test_the_wall_seeds_the_candles_the_visitor_has_lit(): void {
		$lit   = self::factory()->post->create( [ 'post_type' => 'skdon_memorial', 'post_status' => 'publish' ] );
		$other = self::factory()->post->create( [ 'post_type' => 'skdon_memorial', 'post_status' => 'publish' ] );
		$user  = self::factory()->user->create();
		update_user_meta( $user, '_skdon_candles', [ $lit ] );
		wp_set_current_user( $user );

		do_blocks( '<!-- wp:shelter-donations/memorial-wall /-->' );

		$this->assertSame( [ $lit ], wp_interactivity_state( 'shelter-donations/candles' )['candles'] ?? null );
		$this->assertNotContains( $other, wp_interactivity_state( 'shelter-donations/candles' )['candles'] ?? [] );
	}

	public function test_a_visitor_with_no_candles_gets_an_empty_list(): void {
		do_blocks( '<!-- wp:shelter-donations/memorial-wall /-->' );

		$this->assertSame( [], wp_interactivity_state( 'shelter-donations/candles' )['candles'] ?? null, 'Seeded, though empty.' );
	}
}
