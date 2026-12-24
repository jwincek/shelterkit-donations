<?php
/**
 * The server works out which tab is chosen as Contribution Tabs' script does (#172).
 *
 * WordPress works out the tabs' and panels' directives on the server from
 * Contribution_Tabs_State, then the script's getter takes over. Where they
 * disagree, the tabs switch by themselves when the script runs. The cases are
 * in tests/fixtures/contribution-tabs-state.json, which
 * tests/js/contribution-tabs-state.test.mjs checks the script against.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Starter_Shelter\Blocks\Contribution_Tabs_State;

require_once dirname( __DIR__, 2 ) . '/includes/blocks/class-contribution-tabs-state.php';

final class ContributionTabsStateTest extends TestCase {

	/**
	 * The shared cases, by their names.
	 *
	 * @return array<string, array<int, mixed>>
	 */
	public static function tabs(): array {
		$fixture = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/contribution-tabs-state.json' ), true, 512, JSON_THROW_ON_ERROR );
		$cases   = [];
		foreach ( $fixture['isActiveTab'] as $case ) {
			$name = $case['case'];
			unset( $case['case'] );
			$cases[ $name ] = array_values( $case );
		}
		return $cases;
	}

	/**
	 * @dataProvider tabs
	 *
	 * @param array<string, mixed> $state   The tabs' state.
	 * @param array<string, mixed> $context The tab's or panel's context.
	 * @param bool                 $active  Whether the script shows it chosen.
	 */
	public function test_a_tab_is_chosen_when_its_block_chose_its_index( array $state, array $context, bool $active ): void {
		$this->assertSame( $active, Contribution_Tabs_State::is_active_tab( $state, $context ) );
	}
}
