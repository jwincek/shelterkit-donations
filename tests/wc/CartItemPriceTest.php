<?php
/**
 * A cart item costs what the shop says, except a gift's amount.
 *
 * WooCommerce's own add-to-cart took the plugin's sd_amount parameter for
 * any product, and every cart item carrying a custom price was charged it.
 * So ?add-to-cart=ID&sd_amount=1 put anything in the store, or any
 * membership level, in the cart for $1. The forms' request could do the
 * same to a membership by adding sd_amount, because WooCommerce runs the
 * same filter for it. Now only a donation or memorial gift has an amount of
 * the donor's choosing, a membership costs its level's price, and any other
 * product keeps its own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\Core\Activator;
use Starter_Shelter\Core\Membership_Levels;
use Starter_Shelter\WooCommerce\Cart_Handler;
use WC_Form_Handler;
use WC_Product_Simple;
use WP_Ajax_UnitTestCase;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

final class CartItemPriceTest extends WP_Ajax_UnitTestCase {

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
		$_GET     = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	// ─── Helpers ───────────────────────────────────────────────────

	/**
	 * Total the cart as the cart page does, on a request of its own.
	 *
	 * set_custom_price() skips wp-admin, which this AJAX test case starts in,
	 * and runs only on the first two totals of a request, which a test run
	 * is one long one of. Without both, no price but the product's own is
	 * ever charged, and every test here passes with or without the fix.
	 */
	private function fresh_totals(): void {
		global $wp_actions;
		set_current_screen( 'front' );
		unset( $wp_actions['woocommerce_before_calculate_totals'] );
		WC()->cart->calculate_totals();
	}

	/** Follow an add-to-cart link, through WooCommerce's own handler. */
	private function follow( array $query ): void {
		set_current_screen( 'front' );
		$_GET     = $query;
		$_REQUEST = $query;
		WC_Form_Handler::add_to_cart_action();
		$this->fresh_totals();
	}

	/** The one cart item. */
	private function item(): array {
		$items = array_values( WC()->cart->get_cart() );
		$this->assertCount( 1, $items, (string) wp_json_encode( wc_get_notices() ) );
		return $items[0];
	}

	/** A link's query for one of a plugin product's variations. */
	private function variation_query( string $type, array $choice ): array {
		$product = wc_get_product( (int) get_option( 'skdon_' . $type . '_product_id' ) );
		$found   = ( new \ReflectionMethod( Cart_Handler::class, 'find_variation' ) )->invoke( null, $product, $choice, $type );
		$this->assertIsArray( $found );
		return [
			'add-to-cart'  => (string) $product->get_id(),
			'variation_id' => (string) $found['variation_id'],
		] + $found['variation'];
	}

	private function shop_product( string $price ): int {
		$product = new WC_Product_Simple();
		$product->set_name( 'Shelter T-shirt' );
		$product->set_regular_price( $price );
		return $product->save();
	}

	private function ajax( array $post ): array {
		$_POST                = $post;
		$_REQUEST             = $post;
		$this->_last_response = '';
		ob_start();
		try {
			Cart_Handler::ajax_add_to_cart();
		} catch ( WPAjaxDieContinueException | WPAjaxDieStopException $e ) {
			// wp_send_json_*() ends here.
			unset( $e );
		}
		if ( ob_get_level() > 0 && '' === $this->_last_response ) {
			$this->_last_response = (string) ob_get_clean();
		}
		return (array) json_decode( $this->_last_response, true );
	}

	// ─── Links ─────────────────────────────────────────────────────

	public function test_a_link_cannot_set_the_price_of_a_product_in_the_shop(): void {
		$shirt = $this->shop_product( '50' );

		$this->follow( [ 'add-to-cart' => (string) $shirt, 'sd_amount' => '0.01' ] );

		$item = $this->item();
		$this->assertSame( 50.0, (float) $item['line_subtotal'] );
		$this->assertArrayNotHasKey( 'skdon_custom_price', $item, 'Not one of the plugin\'s products.' );
	}

	public function test_a_link_cannot_set_the_price_of_a_membership(): void {
		$this->follow( $this->variation_query( 'membership', [ 'tier' => 'benefactor' ] ) + [ 'sd_amount' => '1' ] );

		$this->assertSame( (float) Membership_Levels::get( 'benefactor' )['amount'], (float) $this->item()['line_subtotal'] );
	}

	public function test_a_link_still_sets_the_amount_of_a_gift(): void {
		$this->follow( $this->variation_query( 'donation', [ 'allocation' => 'general-fund' ] ) + [ 'sd_amount' => '25' ] );

		$this->assertSame( 25.0, (float) $this->item()['line_subtotal'] );
	}

	// ─── The forms' request ────────────────────────────────────────

	public function test_the_forms_request_cannot_change_a_levels_price(): void {
		$reply = $this->ajax( [
			'nonce'        => wp_create_nonce( Cart_Handler::NONCE_ACTION ),
			'product_type' => 'membership',
			'tier'         => 'benefactor',
			'amount'       => '1000',
			'sd_amount'    => '1',
		] );
		$this->assertTrue( $reply['success'], (string) ( $reply['data']['message'] ?? '' ) );
		$this->fresh_totals();

		$this->assertSame( (float) Membership_Levels::get( 'benefactor' )['amount'], (float) $this->item()['line_subtotal'] );
	}

	// ─── A price already in the cart ───────────────────────────────

	public function test_a_custom_price_on_another_product_is_not_charged(): void {
		// As a cart saved in a session before this release could hold it.
		WC()->cart->add_to_cart( $this->shop_product( '50' ), 1, 0, [], [ 'skdon_custom_price' => 1.0 ] );
		$this->fresh_totals();

		$this->assertSame( 50.0, (float) $this->item()['line_subtotal'] );
	}
}
