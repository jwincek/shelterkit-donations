<?php
/**
 * The cart tells the donor each choice once.
 *
 * WooCommerce lists the options of the variation a gift is sold as, and the
 * plugin added a line of its own for the same choice (#205).
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\Core\Activator;
use Starter_Shelter\WooCommerce\Cart_Handler;
use WP_Ajax_UnitTestCase;
use WP_REST_Request;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

final class CartItemDetailsTest extends WP_Ajax_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( 'skdon_products_created' );
		Activator::maybe_create_products();
		wc_load_cart();
		WC()->cart->empty_cart();
		wc_clear_notices();
	}

	public function tear_down(): void {
		WC()->cart->empty_cart();
		wc_clear_notices();
		$_POST    = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	// ─── Helpers ───────────────────────────────────────────────────

	/** Give through a form, and return the cart item. */
	private function give( array $post ): array {
		$_POST    = [ 'nonce' => wp_create_nonce( Cart_Handler::NONCE_ACTION ) ] + $post;
		$_REQUEST = $_POST;
		ob_start();
		try {
			Cart_Handler::ajax_add_to_cart();
		} catch ( WPAjaxDieContinueException | WPAjaxDieStopException $e ) {
			// wp_send_json_*() ends here.
			unset( $e );
		}
		if ( ob_get_level() > 1 ) {
			ob_end_clean();
		}
		$items = array_values( WC()->cart->get_cart() );
		$this->assertCount( 1, $items, (string) $this->_last_response );
		return $items[0];
	}

	/** The plugin's lines for a cart item: name => value. */
	private function lines( array $item ): array {
		return array_column( Cart_Handler::display_cart_item_data( [], $item ), 'value', 'key' );
	}

	public static function gifts(): array {
		return [
			'donation'            => [ [ 'product_type' => 'donation', 'amount' => '25', 'allocation' => 'general-fund' ], 'Allocation', 'General Fund' ],
			'membership'          => [ [ 'product_type' => 'membership', 'tier' => 'family' ], 'Membership Level', 'Family Membership' ],
			'business membership' => [ [ 'product_type' => 'business_membership', 'tier' => 'contributing', 'business_name' => 'Acme Feed' ], 'Membership Level', 'Contributing' ],
			'memorial for a pet'  => [ [ 'product_type' => 'memorial', 'amount' => '50', 'dedication_enabled' => '1', 'dedication_type' => 'memory', 'honoree_name' => 'Rex', 'honoree_type' => 'pet' ], 'Honoree Type', 'Pet' ],
		];
	}

	// ─── Tests ─────────────────────────────────────────────────────

	/** @dataProvider gifts */
	public function test_a_choice_the_option_shows_is_not_repeated( array $gift, string $line, string $value ): void {
		$item = $this->give( $gift );

		$this->assertStringContainsString( $value, implode( ' ', $item['variation'] ), 'WooCommerce lists it.' );
		$this->assertArrayNotHasKey( $line, $this->lines( $item ) );
	}

	/** @dataProvider gifts */
	public function test_the_choice_is_shown_when_no_option_does( array $gift, string $line, string $value ): void {
		$item              = $this->give( $gift );
		$item['variation'] = [];

		$this->assertStringContainsString( $value, $this->lines( $item )[ $line ] ?? '' );
	}

	public function test_a_fund_sold_as_another_ones_variation_is_shown(): void {
		$item                     = $this->give( self::gifts()['donation'][0] );
		$item['skdon_allocation'] = 'spay-neuter';

		$this->assertArrayHasKey( 'Allocation', $this->lines( $item ) );
	}

	public function test_what_only_the_plugin_knows_still_shows(): void {
		$this->assertSame( [ 'In Memory Of' => 'Rex' ], $this->lines( $this->give( self::gifts()['memorial for a pet'][0] ) ) );
	}

	public function test_the_cart_block_lists_the_fund_once(): void {
		$this->give( self::gifts()['donation'][0] );
		$item = rest_do_request( new WP_REST_Request( 'GET', '/wc/store/v1/cart' ) )->get_data()['items'][0];

		$this->assertSame( 1, substr_count( (string) wp_json_encode( [ $item['variation'], $item['item_data'] ] ), 'General Fund' ) );
	}
}
