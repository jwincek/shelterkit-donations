<?php
/**
 * The gift limits as saved under Settings → General, and as the forms use them.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use Starter_Shelter\Admin\Settings;
use Starter_Shelter\Core\Gift_Limits;
use WP_UnitTestCase;

final class GiftLimitsTest extends WP_UnitTestCase {

	private const OPTION = 'starter_shelter_options';

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/template.php';
		Settings::register_settings();
		delete_option( self::OPTION );
	}

	private function save( string $minimum, string $maximum ): void {
		update_option( self::OPTION, [ '_tab' => 'general', 'min_gift_amount' => $minimum, 'max_gift_amount' => $maximum ] );
	}

	/** The limits and presets a rendered form is given. */
	private function form( string $block, array $attributes ): array {
		$html = render_block( [ 'blockName' => "shelter-donations/$block", 'attrs' => $attributes, 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [] ] );
		$tags = new \WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( [ 'class_name' => "sd-$block" ] ) );
		$context = json_decode( (string) $tags->get_attribute( 'data-wp-context' ), true );
		$this->assertTrue( $tags->next_tag( [ 'class_name' => 'sd-custom-input' ] ) );
		$this->assertSame( (string) $context['minAmount'], $tags->get_attribute( 'min' ) );
		$this->assertSame( (string) $context['maxAmount'], $tags->get_attribute( 'max' ) );
		return [ $context['minAmount'], $context['maxAmount'], $context['presetAmounts'] ];
	}

	public static function forms(): array {
		return [ 'donation' => [ 'donation-form' ], 'memorial' => [ 'memorial-form' ] ];
	}

	public function test_a_site_that_never_saved_them_has_the_defaults(): void {
		update_option( self::OPTION, [ 'renewal_reminder_days' => 21 ] );

		$this->assertSame( 10.0, Gift_Limits::minimum() );
		$this->assertSame( 100000.0, Gift_Limits::maximum() );
	}

	public function test_what_is_saved(): void {
		foreach ( [
			[ '25', '500', 25.0, 500.0 ],
			[ '0', '500', 1.0, 500.0 ],
			[ '-5', '500', 1.0, 500.0 ],
			[ '', '', 10.0, 100000.0 ],
			[ '50', '20', 50.0, 50.0 ],
		] as [ $minimum, $maximum, $smallest, $largest ] ) {
			$this->save( $minimum, $maximum );
			$this->assertSame( [ $smallest, $largest ], [ Gift_Limits::minimum(), Gift_Limits::maximum() ], "'$minimum' to '$maximum'" );
		}
	}

	/** @dataProvider forms */
	public function test_a_form_cannot_be_looser_than_the_site( string $block ): void {
		$this->save( '20', '200' );

		$this->assertSame(
			[ 20, 200, [ 25, 100 ] ],
			$this->form( $block, [ 'minAmount' => 1, 'maxAmount' => 100000, 'presetAmounts' => [ 5, 25, 100, 250 ] ] )
		);
	}

	/** @dataProvider forms */
	public function test_a_form_can_be_stricter_than_the_site( string $block ): void {
		$this->assertSame(
			[ 50, 100, [ 50, 100 ] ],
			$this->form( $block, [ 'minAmount' => 50, 'maxAmount' => 100, 'presetAmounts' => [ 25, 50, 100, 250 ] ] )
		);
	}

	/** @dataProvider forms */
	public function test_a_form_whose_range_is_outside_the_sites_still_takes_a_gift( string $block ): void {
		$this->assertSame( [ 10, 10, [] ], $this->form( $block, [ 'minAmount' => 1, 'maxAmount' => 5, 'presetAmounts' => [ 1, 5 ] ] ) );
	}
}
