<?php
/**
 * The Memorial Wall's cards are list items HTML allows (#188).
 *
 * Each card was an <article> with role="listitem" inside the grid's
 * role="list". HTML doesn't allow that role on an article, so the
 * accessibility checker reported every card. The cards are now divs, in
 * both places the markup lives: the cards the server prints, and the
 * <template> the script copies for memorials it loads.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_Interactivity_API;
use WP_UnitTestCase;

final class MemorialWallCardRoleTest extends WP_UnitTestCase {

	/**
	 * Elements HTML allows the listitem role on: those with no implicit role
	 * of their own that could clash, plus li, whose role it already is.
	 */
	private const ALLOWS_LISTITEM = [ 'DIV', 'SPAN', 'LI' ];

	public function set_up(): void {
		parent::set_up();
		// The abilities' Provider loads this on wp_abilities_api_init.
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/memorials.php';
		// State is page-wide and merges: start each test from a fresh page.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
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
	}

	public function test_the_server_cards_are_list_items_html_allows(): void {
		$cards = $this->cards( false );

		$this->assertCount( 2, $cards );
		foreach ( $cards as $card ) {
			$this->assertSame( 'listitem', $card['role'] );
			$this->assertContains( $card['tag'], self::ALLOWS_LISTITEM, "HTML doesn't allow the listitem role on {$card['tag']}." );
		}
	}

	public function test_the_script_template_card_matches_the_server_cards(): void {
		$template = $this->cards( true );
		$server   = $this->cards( false );

		$this->assertCount( 1, $template, 'The template holds one card for the script to copy.' );
		$this->assertSame( 'listitem', $template[0]['role'] );
		$this->assertSame( $server[0]['tag'], $template[0]['tag'], 'Cards the script adds are the same element as those the server prints.' );
	}

	public function test_no_article_carries_a_role(): void {
		$tags  = new WP_HTML_Tag_Processor( $this->html() );
		$roles = [];
		while ( $tags->next_tag( 'article' ) ) {
			if ( null !== $tags->get_attribute( 'role' ) ) {
				$roles[] = $tags->get_attribute( 'role' );
			}
		}
		$this->assertSame( [], $roles, 'HTML allows an article only a few roles, and none the wall uses.' );
	}

	public function test_the_cards_are_in_the_list(): void {
		$tags = new WP_HTML_Tag_Processor( $this->html() );
		$this->assertTrue( $tags->next_tag( [ 'class_name' => 'sd-memorial-grid' ] ) );
		$this->assertSame( 'list', $tags->get_attribute( 'role' ) );
	}

	private function html(): string {
		return do_blocks( '<!-- wp:shelter-donations/memorial-wall /-->' );
	}

	/**
	 * The memorial cards, inside the script's template or outside it.
	 *
	 * @return list<array{tag: string, role: ?string}>
	 */
	private function cards( bool $in_template ): array {
		$tags     = new WP_HTML_Tag_Processor( $this->html() );
		$template = 0;
		$cards    = [];
		while ( $tags->next_tag( [ 'tag_closers' => 'visit' ] ) ) {
			if ( 'TEMPLATE' === $tags->get_tag() ) {
				$template += $tags->is_tag_closer() ? -1 : 1;
				continue;
			}
			if ( $tags->is_tag_closer() || ! $tags->has_class( 'sd-memorial-card' ) ) {
				continue;
			}
			if ( ( $template > 0 ) === $in_template ) {
				$cards[] = [
					'tag'  => (string) $tags->get_tag(),
					'role' => $tags->get_attribute( 'role' ),
				];
			}
		}
		return $cards;
	}
}
