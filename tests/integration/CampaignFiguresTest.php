<?php
/**
 * Every view of a campaign shows the campaign-progress ability's figures (#117).
 *
 * Campaign Card read its figures from the ability, which counts a donation
 * drive in dollars and a membership drive in members. Campaign Progress, the
 * campaign REST endpoints (which Campaign Progress's auto-refresh reads) and
 * the shelter-donations/campaign bindings source each summed donations for
 * every campaign, so a membership drive showed "$0.00 raised of $50.00 goal".
 * Their SQL also matched the campaign's term ID against term_taxonomy_id, two
 * IDs that are only usually the same.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_REST_Request;
use WP_UnitTestCase;

use function Starter_Shelter\Abilities\Donations\create as create_donation;
use function Starter_Shelter\Abilities\Memberships\create as create_membership;
use function Starter_Shelter\Abilities\Reports\campaign_progress;

final class CampaignFiguresTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		foreach ( [ 'reports', 'donations', 'memberships' ] as $f ) {
			require_once dirname( __DIR__, 2 ) . "/includes/abilities/{$f}.php";
		}
	}

	private function campaign( string $type, float $goal ): int {
		$id = self::factory()->term->create( [ 'taxonomy' => 'skdon_campaign', 'name' => "Figures {$type}" ] );
		update_term_meta( $id, '_skdon_campaign_type', $type );
		update_term_meta( $id, '_skdon_goal', $goal );
		update_term_meta( $id, '_skdon_end_date', wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ) );
		return $id;
	}

	/** A donation drive: $350 from two donors, one of whom gave twice. */
	private function donation_drive(): int {
		$id = $this->campaign( 'donation_drive', 1000 );
		create_donation( [ 'donor_email' => 'a@example.test', 'donor_name' => 'A', 'amount' => 100, 'campaign_id' => $id ] );
		create_donation( [ 'donor_email' => 'a@example.test', 'donor_name' => 'A', 'amount' => 50, 'campaign_id' => $id ] );
		create_donation( [ 'donor_email' => 'b@example.test', 'donor_name' => 'B', 'amount' => 200, 'campaign_id' => $id ] );
		create_donation( [ 'donor_email' => 'c@example.test', 'donor_name' => 'C', 'amount' => 999 ] );
		return $id;
	}

	/** A membership drive: three members against a goal of ten. */
	private function membership_drive(): int {
		$id = $this->campaign( 'membership_drive', 10 );
		foreach ( [ 'm1', 'm2', 'm3' ] as $i => $who ) {
			create_membership( [ 'donor_email' => "{$who}@example.test", 'donor_name' => "Member {$i}", 'tier' => 'single', 'amount' => 10, 'campaign_id' => $id ] );
		}
		return $id;
	}

	/** @return array<string, mixed> */
	private function rest( int $id ): array {
		$response = rest_do_request( new WP_REST_Request( 'GET', "/shelter-donations/v1/campaign/{$id}" ) );
		$this->assertSame( 200, $response->get_status() );
		return $response->get_data();
	}

	private function bound( int $id, string $field ): string {
		$args = wp_json_encode( [ 'id' => $id, 'field' => $field ] );
		$html = do_blocks( '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"shelter-donations/campaign","args":' . $args . '}}}} --><p>unbound</p><!-- /wp:paragraph -->' );
		return trim( wp_strip_all_tags( $html ) );
	}

	/** @return array{0: string, 1: array<string, mixed>} The block's text and its context's figures. */
	private function progress_block( int $id ): array {
		$html = do_blocks( '<!-- wp:shelter-donations/campaign-progress {"campaignId":' . $id . '} /-->' );
		$tags = new WP_HTML_Tag_Processor( $html );
		$tags->next_tag( [ 'class_name' => 'sd-campaign-progress' ] );
		$context = json_decode( (string) $tags->get_attribute( 'data-wp-context' ), true );
		return [ (string) preg_replace( '/\s+/', ' ', trim( wp_strip_all_tags( $html ) ) ), $context['campaign'] ];
	}

	public function test_a_donation_drive_counts_dollars_and_donors_everywhere(): void {
		$id      = $this->donation_drive();
		$ability = campaign_progress( [ 'campaign_id' => $id ] );

		$this->assertSame( 350.0, $ability['raised'] );
		$this->assertSame( 2, $ability['donor_count'], 'Two donors, though one gave twice.' );

		$rest = $this->rest( $id );
		$this->assertSame( 'donation_drive', $rest['type'] );
		$this->assertSame( 350.0, $rest['raised'] );
		$this->assertSame( 35.0, $rest['progress'] );
		$this->assertSame( 2, $rest['donor_count'] );
		$this->assertSame( $ability['raised_formatted'], $rest['total_formatted'] );

		$this->assertSame( $ability['raised_formatted'], $this->bound( $id, 'raised_formatted' ) );
		$this->assertSame( '35%', $this->bound( $id, 'progress_formatted' ) );
		$this->assertSame( '2', $this->bound( $id, 'donor_count' ) );

		[ $text, $figures ] = $this->progress_block( $id );
		$this->assertSame( $ability['raised_formatted'], $figures['totalFormatted'] );
		$this->assertSame( 35, $figures['progress'] );
		$this->assertSame( '2', $figures['donorCount'] );
		$this->assertStringContainsString( $ability['raised_formatted'] . ' raised', $text );
		$this->assertStringContainsString( '2 donors', $text );
	}

	public function test_a_membership_drive_counts_members_everywhere(): void {
		$id      = $this->membership_drive();
		$ability = campaign_progress( [ 'campaign_id' => $id ] );

		$this->assertSame( 3, $ability['member_count'] );
		$this->assertSame( 30.0, $ability['progress'] );

		$rest = $this->rest( $id );
		$this->assertSame( 'membership_drive', $rest['type'] );
		$this->assertSame( 'members', $rest['goal_unit'] );
		$this->assertSame( 3, $rest['member_count'] );
		$this->assertSame( '3', $rest['total_formatted'] );
		$this->assertSame( 30.0, $rest['progress'], 'Progress counts members, not dollars.' );
		$this->assertSame( $ability['goal_formatted'], $rest['goal_formatted'] );

		$this->assertSame( '30%', $this->bound( $id, 'progress_formatted' ) );
		$this->assertSame( '3', $this->bound( $id, 'member_count' ) );

		[ $text, $figures ] = $this->progress_block( $id );
		$this->assertSame( '3', $figures['totalFormatted'] );
		$this->assertSame( 30, $figures['progress'] );
		$this->assertStringContainsString( '3 joined', $text );
		$this->assertStringContainsString( 'of 10 goal', $text );
		$this->assertStringNotContainsString( '$', $text, 'No dollar figures for a membership drive.' );
		$this->assertStringNotContainsString( 'donors', $text );
	}

	public function test_the_list_endpoint_gives_each_campaign_its_own_kind_of_figures(): void {
		$gifts   = $this->donation_drive();
		$members = $this->membership_drive();

		$response = rest_do_request( new WP_REST_Request( 'GET', '/shelter-donations/v1/campaigns' ) );
		$listed   = array_column( $response->get_data(), null, 'id' );

		$this->assertSame( 35.0, $listed[ $gifts ]['progress'] );
		$this->assertSame( 30.0, $listed[ $members ]['progress'] );
		$this->assertSame( '3', $listed[ $members ]['total_formatted'] );
	}

	public function test_a_campaign_whose_two_ids_differ_still_counts_its_gifts(): void {
		global $wpdb;
		// A term row with no taxonomy row moves term_id ahead of term_taxonomy_id,
		// as on a site whose tables have drifted apart.
		$wpdb->insert( $wpdb->terms, [ 'name' => 'Stray', 'slug' => 'stray-' . wp_generate_password( 6, false ) ] );

		$id   = $this->donation_drive();
		$term = get_term( $id, 'skdon_campaign' );
		$this->assertNotSame( (int) $term->term_id, (int) $term->term_taxonomy_id, 'The two IDs differ.' );

		$this->assertSame( 350.0, $this->rest( $id )['raised'] );
		$this->assertSame( 2, $this->rest( $id )['donor_count'] );
		[ , $figures ] = $this->progress_block( $id );
		$this->assertSame( 35, $figures['progress'] );
	}
}
