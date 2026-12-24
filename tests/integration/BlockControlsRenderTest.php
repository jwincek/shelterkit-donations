<?php
/**
 * The settings #118 gave an editor control reach the page.
 *
 * BlockAttributeControlsTest checks that each one has a control; this checks
 * that what the control saves renders. The Membership Form also drops a
 * default level its type doesn't have, which would show no level selected
 * yet let the visitor submit, only to be told the level isn't available.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

final class BlockControlsRenderTest extends WP_UnitTestCase {

	/** @param array<string, mixed> $attributes */
	private function render( string $block, array $attributes ): string {
		return do_blocks( '<!-- wp:shelter-donations/' . $block . ' ' . wp_json_encode( $attributes ) . ' /-->' );
	}

	/** @return array<string, mixed> The first interactivity context in the markup. */
	private function context( string $html ): array {
		$tags = new WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag() ) {
			$context = $tags->get_attribute( 'data-wp-context' );
			if ( is_string( $context ) ) {
				return (array) json_decode( $context, true );
			}
		}
		return [];
	}

	public function test_campaign_progress_paints_the_bar_in_the_chosen_color(): void {
		$campaign = self::factory()->term->create( [ 'taxonomy' => 'skdon_campaign', 'name' => 'Bar color' ] );
		update_term_meta( $campaign, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $campaign, '_skdon_goal', 1000 );

		// WordPress rewrites the bar's style without spaces when it works out
		// the width on the server (#172).
		$this->assertMatchesRegularExpression( '/background-color:\s*#0284c7;/', $this->render( 'campaign-progress', [ 'campaignId' => $campaign, 'progressBarColor' => '#0284c7' ] ) );
		$this->assertMatchesRegularExpression( '/background-color:\s*#059669;/', $this->render( 'campaign-progress', [ 'campaignId' => $campaign, 'progressBarColor' => 'red;} body{display:none' ] ), 'Anything but a hex color falls back to the default.' );
	}

	public function test_the_membership_form_preselects_the_default_level_its_type_has(): void {
		$family = $this->context( $this->render( 'membership-form', [ 'membershipType' => 'individual', 'defaultTier' => 'family' ] ) );
		$this->assertSame( 'family', $family['defaultTier'] );

		$patron = $this->context( $this->render( 'membership-form', [ 'membershipType' => 'business', 'defaultTier' => 'patron' ] ) );
		$this->assertSame( 'patron', $patron['defaultTier'] );

		$none = $this->context( $this->render( 'membership-form', [ 'membershipType' => 'business', 'defaultTier' => 'family' ] ) );
		$this->assertSame( '', $none['defaultTier'], 'Business memberships have no Family level.' );
	}

	/**
	 * Cards draws cards whether or not they list benefits (#128). With Show
	 * Benefits List off, its default, Cards drew the Simple List, and Columns
	 * did nothing.
	 */
	public function test_the_membership_forms_cards_layout_draws_cards_with_or_without_benefits(): void {
		$plain = $this->render( 'membership-form', [ 'layout' => 'cards', 'columns' => 2 ] );
		$this->assertStringContainsString( 'class="sd-tiers-grid sd-columns-2', $plain );
		$this->assertStringNotContainsString( 'sd-tiers-list', $plain );
		$this->assertStringNotContainsString( 'sd-tier-benefits', $plain );

		$this->assertStringContainsString( 'sd-tier-benefits', $this->render( 'membership-form', [ 'layout' => 'cards', 'showBenefits' => true ] ) );
		$this->assertStringContainsString( 'class="sd-tiers-list', $this->render( 'membership-form', [ 'layout' => 'list' ] ) );
	}

	public function test_the_memorial_form_takes_its_maximum(): void {
		$this->assertSame( 500, $this->context( $this->render( 'memorial-form', [ 'maxAmount' => 500 ] ) )['maxAmount'] );
	}

	public function test_contribution_tabs_draw_the_chosen_icons(): void {
		$html = $this->render( 'contribution-tabs', [ 'tabIcons' => [ '', 'format-quote', 'heart' ] ] );
		$tabs = array_slice( explode( 'role="tab"', $html ), 1 );

		$this->assertCount( 3, $tabs );
		$this->assertStringNotContainsString( 'sd-tab-icon', $tabs[0], 'None draws no icon.' );
		$this->assertStringContainsString( 'M6 17h3l2-4V7H5v6h3zm8 0h3l2-4V7h-6v6h3z', $tabs[1], 'The quote.' );
		$this->assertStringContainsString( 'M12 21.35l-1.45-1.32', $tabs[2], 'The heart.' );
	}
}
