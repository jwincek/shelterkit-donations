<?php
/**
 * The Memorial Wall always prints its empty message (#183).
 *
 * The template printed "No memorials found." only when the page loaded with
 * no memorials. A search or filter that then found nothing showed only
 * "0 memorials": the message's binding had nothing on the page to show. Now
 * the message and its Clear Filters link are always printed, starting
 * hidden when they don't apply, and the script shows and hides them. The
 * script's side is in tests/js/memorial-wall-state.test.mjs.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_Interactivity_API;
use WP_UnitTestCase;

final class MemorialWallEmptyStateTest extends WP_UnitTestCase {

	/**
	 * The request address before the test, put back after it.
	 *
	 * @var string|null
	 */
	private $request_uri;

	public function set_up(): void {
		parent::set_up();
		// The abilities' Provider loads this on wp_abilities_api_init.
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/memorials.php';
		// State is page-wide and merges: start each test from a fresh page.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		$this->request_uri           = $_SERVER['REQUEST_URI'] ?? null;
		// The Clear Filters link is the page's address without the filters.
		$_SERVER['REQUEST_URI'] = '/memorials/';
		$_GET                   = [];
	}

	public function tear_down(): void {
		$_GET = [];
		if ( null === $this->request_uri ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $this->request_uri;
		}
		parent::tear_down();
	}

	public function test_a_wall_with_no_memorials_shows_the_message_without_clear_filters(): void {
		$wall = $this->render();

		$this->assertTrue( $wall['message shown'] );
		$this->assertSame( 'No memorials found.', $wall['message'] );
		$this->assertFalse( $wall['clear shown'], 'Nothing is filtered, so there is nothing to clear.' );
	}

	public function test_a_wall_with_memorials_still_prints_the_message_hidden(): void {
		$this->memorial( 'Biscuit' );

		$wall = $this->render();

		$this->assertTrue( $wall['message printed'], 'A later search that finds nothing needs the message on the page.' );
		$this->assertFalse( $wall['message shown'] );
		$this->assertTrue( $wall['clear printed'] );
		$this->assertFalse( $wall['clear shown'] );
	}

	public function test_a_search_that_finds_memorials_keeps_clear_filters_ready(): void {
		$this->memorial( 'Biscuit' );

		$wall = $this->render( [ 'memorial-search' => 'Biscuit' ] );

		$this->assertFalse( $wall['message shown'] );
		$this->assertTrue( $wall['clear shown'], 'Shown as soon as the script shows the message.' );
	}

	public function test_a_search_that_finds_nothing_shows_the_message_and_clear_filters(): void {
		$this->memorial( 'Biscuit' );
		$_SERVER['REQUEST_URI'] = '/memorials/?ref=newsletter&memorial-search=Nobody';

		$wall = $this->render( [ 'memorial-search' => 'Nobody' ] );

		$this->assertTrue( $wall['message shown'] );
		$this->assertTrue( $wall['clear shown'] );
		$this->assertSame( '/memorials/?ref=newsletter', $wall['clear href'], 'Without JavaScript the link loads the unfiltered wall.' );
	}

	public function test_the_message_and_clear_filters_follow_the_script(): void {
		$wall = $this->render();

		$this->assertSame( '!state.isEmpty', $wall['message binding'] );
		$this->assertSame( '!state.hasActiveFilters', $wall['clear binding'] );
		$this->assertSame( 'actions.clearFilters', $wall['clear action'], 'With JavaScript the wall clears in place.' );
	}

	public function test_the_message_is_outside_the_list_of_memorials(): void {
		$wall = $this->render( [ 'memorial-search' => 'Nobody' ] );

		$this->assertTrue( $wall['message printed'] );
		$this->assertFalse( $wall['message in the list'], 'A list role allows only list items; its link would break that whenever the message shows.' );
	}

	public function test_the_block_empty_message_is_used(): void {
		$this->memorial( 'Biscuit' );

		$wall = $this->render( [], [ 'emptyMessage' => 'No tributes yet.' ] );

		$this->assertSame( 'No tributes yet.', $wall['message'] );
	}

	/**
	 * What the wall prints for its empty message and Clear Filters link.
	 *
	 * @param array<string, string> $query      The page's memorial-* parameters.
	 * @param array<string, mixed>  $attributes The block's attributes.
	 * @return array<string, mixed>
	 */
	private function render( array $query = [], array $attributes = [] ): array {
		$_GET = $query;
		$json = $attributes ? ' ' . wp_json_encode( $attributes ) : '';
		$html = do_blocks( "<!-- wp:shelter-donations/memorial-wall{$json} /-->" );
		$tags = new WP_HTML_Tag_Processor( $html );

		$wall = [
			'message in the list' => false,
			'message printed'     => false,
			'message shown'       => false,
			'message binding'     => null,
			'clear printed'       => false,
			'clear shown'         => false,
			'clear binding'       => null,
			'clear action'        => null,
			'clear href'          => null,
		];
		// Whether each open DIV is the list of memorials, innermost last.
		$divs = [];
		while ( $tags->next_tag( [ 'tag_closers' => 'visit' ] ) ) {
			if ( 'DIV' === $tags->get_tag() && $tags->is_tag_closer() ) {
				array_pop( $divs );
				continue;
			}
			if ( $tags->is_tag_closer() ) {
				continue;
			}
			if ( 'DIV' === $tags->get_tag() ) {
				$divs[] = 'list' === $tags->get_attribute( 'role' );
			}
			if ( 'DIV' === $tags->get_tag() && $tags->has_class( 'sd-empty-state' ) ) {
				$wall['message in the list'] = in_array( true, array_slice( $divs, 0, -1 ), true );
				$wall['message printed']     = true;
				$wall['message shown']       = null === $tags->get_attribute( 'hidden' );
				$wall['message binding']     = $tags->get_attribute( 'data-wp-bind--hidden' );
			}
			if ( 'A' === $tags->get_tag() && $tags->has_class( 'sd-clear-filters' ) ) {
				$wall['clear printed'] = true;
				$wall['clear shown']   = null === $tags->get_attribute( 'hidden' );
				$wall['clear binding'] = $tags->get_attribute( 'data-wp-bind--hidden' );
				$wall['clear action']  = $tags->get_attribute( 'data-wp-on--click' );
				$wall['clear href']    = $tags->get_attribute( 'href' );
			}
		}

		// The message's own paragraph, as the visitor reads it.
		$wall['message'] = preg_match( '#<div\s[^>]*class="sd-empty-state"[^>]*>.*?<p>(.*?)</p>#s', $html, $m )
			? html_entity_decode( trim( $m[1] ) )
			: null;

		return $wall;
	}

	private function memorial( string $name ): int {
		$id = self::factory()->post->create( [ 'post_type' => 'skdon_memorial', 'post_status' => 'publish', 'post_title' => $name ] );
		update_post_meta( $id, '_skdon_honoree_name', $name );
		update_post_meta( $id, '_skdon_memorial_type', 'pet' );
		// The wall lists memorials by this date, and so only those with one.
		update_post_meta( $id, '_skdon_donation_date', '2026-03-01 10:00:00' );
		return $id;
	}
}
