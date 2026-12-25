<?php
/**
 * The Memorial Wall's search box and filter dropdowns have names (#189).
 *
 * The type and year dropdowns had no label, so a screen reader announced
 * only the chosen option, such as "All Types" or "All Years". The search
 * box was named only by its placeholder, which disappears once someone
 * types. Each control now has a label of its own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_Interactivity_API;
use WP_UnitTestCase;

final class MemorialWallControlNamesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// The abilities' Provider loads this on wp_abilities_api_init.
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/memorials.php';
		// State is page-wide and merges: start each test from a fresh page.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		// Two years, so the wall prints its year dropdown.
		foreach ( [ 'Biscuit' => '2025-11-02 10:00:00', 'Grandma Rose' => '2026-03-01 10:00:00' ] as $name => $date ) {
			\Starter_Shelter\Abilities\Memorials\create(
				[
					'honoree_name'    => $name,
					'memorial_type'   => 'Biscuit' === $name ? 'pet' : 'person',
					'dedication_type' => 'memory',
					'donation_date'   => $date,
					'tribute_message' => 'Always remembered.',
					'amount'          => 25,
					'donor_name'      => 'Sam Lee',
					'donor_email'     => 'sam@example.org',
				]
			);
		}
	}

	public function test_every_control_has_a_name(): void {
		$controls = $this->controls();

		$this->assertSame(
			[ 'memorial-search', 'memorial-type', 'memorial-dedication', 'memorial-year' ],
			array_keys( $controls ),
			'The wall prints its search box and all three dropdowns.'
		);
		$unnamed = array_keys( array_filter( $controls, static fn ( string $name ): bool => '' === $name ) );
		$this->assertSame( [], $unnamed, 'A placeholder or the chosen option is not a name.' );
	}

	public function test_each_control_says_what_it_does(): void {
		$this->assertSame(
			[
				'memorial-search'     => 'Search tributes',
				'memorial-type'       => 'Filter by type',
				'memorial-dedication' => 'Filter by dedication',
				'memorial-year'       => 'Filter by year',
			],
			$this->controls()
		);
	}

	public function test_the_names_are_translated(): void {
		$translate = static function ( string $translation, string $text, string $domain ): string {
			return 'shelterkit-donations' === $domain ? '«' . $text . '»' : $translation;
		};
		add_filter( 'gettext', $translate, 10, 3 );
		try {
			$controls = $this->controls();
		} finally {
			remove_filter( 'gettext', $translate, 10 );
		}

		foreach ( $controls as $field => $name ) {
			$this->assertMatchesRegularExpression( '/^«.+»$/u', $name, "{$field}'s name goes through translation." );
		}
	}

	/**
	 * Each search box and dropdown, by field name, with its aria-label.
	 *
	 * The wall names its controls with aria-label, as the dedication
	 * dropdown always has. A placeholder doesn't count: it disappears once
	 * someone types.
	 *
	 * @return array<string, string>
	 */
	private function controls(): array {
		$tags     = new WP_HTML_Tag_Processor( do_blocks( '<!-- wp:shelter-donations/memorial-wall /-->' ) );
		$controls = [];
		while ( $tags->next_tag() ) {
			$tag = $tags->get_tag();
			if ( 'SELECT' !== $tag && ! ( 'INPUT' === $tag && 'search' === $tags->get_attribute( 'type' ) ) ) {
				continue;
			}
			$controls[ (string) $tags->get_attribute( 'name' ) ] = trim( (string) $tags->get_attribute( 'aria-label' ) );
		}
		return $controls;
	}
}
