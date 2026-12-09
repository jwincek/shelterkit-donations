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
		// The abilities' Provider loads this on wp_abilities_api_init.
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/memorials.php';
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

	/**
	 * The candle button's label and count are translated (#124). The label
	 * was built from English text, and the count used one string for every
	 * plural, which is wrong in languages with more than two forms.
	 */
	public function test_the_candle_button_text_is_translated(): void {
		$lit   = $this->memorial( 'Biscuit', 3 );
		$this->memorial( 'Marmalade', 1 );
		$user  = self::factory()->user->create();
		update_user_meta( $user, '_skdon_candles', [ $lit ] );
		wp_set_current_user( $user );

		// Mark every string as translated.
		$mark = static fn ( string $translation ): string => '«' . $translation . '»';
		add_filter( 'gettext_shelterkit-donations', $mark );
		add_filter( 'ngettext_shelterkit-donations', $mark );

		$html = do_blocks( '<!-- wp:shelter-donations/memorial-wall /-->' );

		$this->assertStringContainsString( 'aria-label="«Remove candle for Biscuit»"', $html );
		$this->assertStringContainsString( 'aria-label="«Light a candle for Marmalade»"', $html );
		$this->assertStringContainsString( '«3 candles»', $html );
		$this->assertStringContainsString( '«1 candle»', $html, 'The singular comes from the same _n() call.' );
	}

	private function memorial( string $name, int $candles ): int {
		$id = self::factory()->post->create( [ 'post_type' => 'skdon_memorial', 'post_status' => 'publish', 'post_title' => $name ] );
		update_post_meta( $id, '_skdon_honoree_name', $name );
		update_post_meta( $id, '_skdon_memorial_type', 'pet' );
		// The wall lists memorials by this date, and so only those with one.
		update_post_meta( $id, '_skdon_donation_date', '2026-03-01 10:00:00' );
		update_post_meta( $id, '_skdon_candle_count', $candles );
		return $id;
	}
}
