<?php
/**
 * Campaign Card's progress bar has a name and sits on the track (#187).
 *
 * The card put role="progressbar" and its values on the fill, the inner bar
 * whose width is the progress and which the script animates, and gave it no
 * name, so a screen reader announced an unnamed progress bar. It's now on
 * the track, named by the card's campaign heading, so each card on a page
 * with several campaigns announces its own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_Interactivity_API;
use WP_UnitTestCase;

use function Starter_Shelter\Abilities\Donations\create as create_donation;

final class CampaignCardProgressBarTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		foreach ( [ 'reports', 'donations' ] as $file ) {
			require_once dirname( __DIR__, 2 ) . "/includes/abilities/{$file}.php";
		}
	}

	public function test_the_progress_bar_is_the_track_and_carries_the_values(): void {
		$campaign = $this->campaign( 'Winter Warmth', 1000 );
		create_donation( [ 'donor_email' => 'a@example.test', 'donor_name' => 'A', 'amount' => 300, 'campaign_id' => $campaign ] );

		$card = $this->render( [ $campaign ] )[0];

		$this->assertCount( 1, $card['bars'], 'One progress bar per card.' );
		$bar = $card['bars'][0];
		$this->assertContains( 'sd-progress-bar', $bar['classes'], 'The track, not the fill, whose width animates.' );
		$this->assertSame( [ '30', '0', '100' ], [ $bar['now'], $bar['min'], $bar['max'] ] );
		$this->assertSame( [], $card['fill aria'], 'The fill carries no role or values of its own.' );
	}

	public function test_the_progress_bar_is_named_after_its_campaign(): void {
		$campaign = $this->campaign( 'Winter Warmth', 1000 );

		$card = $this->render( [ $campaign ] )[0];

		$this->assertNotNull( $card['bars'][0]['labelledby'] );
		$this->assertSame( 'Winter Warmth', $card['names'][ $card['bars'][0]['labelledby'] ] ?? null, 'Named by the heading with the campaign name.' );
	}

	public function test_each_card_on_a_page_names_its_own_bar(): void {
		$cards = $this->render( [ $this->campaign( 'Winter Warmth', 1000 ), $this->campaign( 'Spring Kittens', 500 ) ] );

		$this->assertSame( 'Winter Warmth', $cards[0]['names'][ $cards[0]['bars'][0]['labelledby'] ] ?? null );
		$this->assertSame( 'Spring Kittens', $cards[1]['names'][ $cards[1]['bars'][0]['labelledby'] ] ?? null );
		$this->assertNotSame( $cards[0]['bars'][0]['labelledby'], $cards[1]['bars'][0]['labelledby'] );
	}

	private function campaign( string $name, float $goal ): int {
		$id = self::factory()->term->create( [ 'taxonomy' => 'skdon_campaign', 'name' => $name ] );
		update_term_meta( $id, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $id, '_skdon_goal', $goal );
		return $id;
	}

	/**
	 * Each card's progress bars, the ARIA on its fill, and its headings by id.
	 *
	 * @param list<int> $campaigns One card for each campaign, on one page.
	 * @return list<array<string, mixed>>
	 */
	private function render( array $campaigns ): array {
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
		$content                     = '';
		foreach ( $campaigns as $campaign ) {
			$content .= '<!-- wp:shelter-donations/campaign-card ' . wp_json_encode( [ 'campaignId' => $campaign ] ) . ' /-->';
		}
		$tags = new WP_HTML_Tag_Processor( do_blocks( $content ) );

		$cards = [];
		while ( $tags->next_tag() ) {
			if ( $tags->has_class( 'sd-campaign-card' ) ) {
				$cards[] = [
					'bars'      => [],
					'fill aria' => [],
					'names'     => [],
				];
				continue;
			}
			$card = count( $cards ) - 1;
			if ( $card < 0 ) {
				continue;
			}
			if ( 'progressbar' === $tags->get_attribute( 'role' ) ) {
				$cards[ $card ]['bars'][] = [
					'classes'    => iterator_to_array( $tags->class_list(), false ),
					'labelledby' => $tags->get_attribute( 'aria-labelledby' ),
					'now'        => $tags->get_attribute( 'aria-valuenow' ),
					'min'        => $tags->get_attribute( 'aria-valuemin' ),
					'max'        => $tags->get_attribute( 'aria-valuemax' ),
				];
			}
			if ( $tags->has_class( 'sd-progress-fill' ) ) {
				foreach ( [ 'role', 'aria-valuenow', 'aria-valuemin', 'aria-valuemax', 'aria-label', 'aria-labelledby' ] as $name ) {
					if ( null !== $tags->get_attribute( $name ) ) {
						$cards[ $card ]['fill aria'][] = $name;
					}
				}
			}
			if ( $tags->has_class( 'sd-campaign-name' ) && null !== $tags->get_attribute( 'id' ) ) {
				$id = (string) $tags->get_attribute( 'id' );
				$tags->next_token();
				$cards[ $card ]['names'][ $id ] = html_entity_decode( trim( (string) $tags->get_modifiable_text() ) );
			}
		}
		return $cards;
	}
}
