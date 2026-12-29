<?php
/**
 * The server holds online gifts to the site's minimum and maximum.
 *
 * A form's Minimum Amount was checked only in the donor's browser, so a
 * request that skipped the form could give any amount from $1, and the
 * form's request had no maximum at all.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\Core\Activator;
use Starter_Shelter\WooCommerce\Cart_Handler;
use WC_Form_Handler;
use WC_Product_Simple;
use WP_Ajax_UnitTestCase;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

final class GiftLimitsTest extends WP_Ajax_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( 'skdon_products_created' );
		delete_option( 'starter_shelter_options' );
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

	private function limits( int $minimum, int $maximum = 100000 ): void {
		update_option( 'starter_shelter_options', [ 'min_gift_amount' => $minimum, 'max_gift_amount' => $maximum ] );
	}

	/** Send what a form sends. */
	private function give( string $type, string $amount, array $more = [] ): array {
		// Each gift is a request of its own, more than 3 seconds apart.
		delete_transient( 'skdon_cart_rate_' . ( get_current_user_id() ?: wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$_POST                = $more + [
			'nonce'        => wp_create_nonce( Cart_Handler::NONCE_ACTION ),
			'product_type' => $type,
			'amount'       => $amount,
			'honoree_type' => 'pet',
			'honoree_name' => 'Rex',
		];
		$_REQUEST             = $_POST;
		$this->_last_response = '';
		ob_start();
		try {
			Cart_Handler::ajax_add_to_cart();
		} catch ( WPAjaxDieContinueException | WPAjaxDieStopException $e ) {
			unset( $e );
		}
		if ( ob_get_level() > 0 && '' === $this->_last_response ) {
			$this->_last_response = (string) ob_get_clean();
		}
		return (array) json_decode( $this->_last_response, true );
	}

	private function variation( string $type ): array {
		$product = wc_get_product( (int) get_option( 'skdon_' . $type . '_product_id' ) );
		$choice  = [ 'allocation' => 'general-fund', 'honoree_type' => 'pet' ];
		$found   = ( new \ReflectionMethod( Cart_Handler::class, 'find_variation' ) )->invoke( null, $product, $choice, $type );
		$this->assertIsArray( $found );
		return [ $product->get_id(), $found['variation_id'], $found['variation'] ];
	}

	/** Follow an add-to-cart link. */
	private function follow( string $type, array $query ): void {
		[ $product, $variation_id, $variation ] = $this->variation( $type );
		set_current_screen( 'front' );
		$_REQUEST = $query + [ 'add-to-cart' => (string) $product, 'variation_id' => (string) $variation_id ] + $variation;
		$_GET     = $_REQUEST;
		WC_Form_Handler::add_to_cart_action();
	}

	/** Put a gift straight in the cart, as a saved session does. */
	private function put_in_cart( string $type, array $data ): void {
		[ $product, $variation_id, $variation ] = $this->variation( $type );
		$this->assertNotFalse( WC()->cart->add_to_cart( $product, 1, $variation_id, $variation, $data ) );
		wc_clear_notices();
	}

	/** The errors shown at the cart and checkout. */
	private function check_cart(): array {
		wc_clear_notices();
		do_action( 'woocommerce_check_cart_items' );
		return wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
	}

	public static function gift_types(): array {
		return [ 'donation' => [ 'donation' ], 'memorial' => [ 'memorial' ] ];
	}

	// ─── The forms' request ────────────────────────────────────────

	/** @dataProvider gift_types */
	public function test_the_forms_request_is_held_to_the_limits( string $type ): void {
		foreach ( [ '9.99' => 'minimum gift amount is $10.', '100001' => 'maximum gift amount is $100,000.', '0' => 'valid amount' ] as $amount => $why ) {
			$reply = $this->give( $type, (string) $amount );
			$this->assertFalse( $reply['success'], "$amount" );
			$this->assertStringContainsString( $why, $reply['data']['message'] );
		}
		$this->assertTrue( WC()->cart->is_empty() );

		$reply = $this->give( $type, '10' );
		$this->assertTrue( $reply['success'], (string) ( $reply['data']['message'] ?? '' ) );
	}

	public function test_an_unknown_type_does_not_skip_the_limits(): void {
		$this->assertFalse( $this->give( 'anything', '1' )['success'] );
		$this->assertTrue( WC()->cart->is_empty() );
	}

	public function test_the_settings_move_the_limits(): void {
		$this->limits( 5, 50 );

		$this->assertFalse( $this->give( 'donation', '4' )['success'] );
		$this->assertFalse( $this->give( 'donation', '51' )['success'] );
		$this->assertTrue( $this->give( 'donation', '5' )['success'] );
	}

	public function test_the_maximum_can_still_be_filtered(): void {
		add_filter( 'starter_shelter_max_donation_amount', static fn() => 500 );

		$this->assertFalse( $this->give( 'donation', '501' )['success'] );
	}

	public function test_a_membership_is_not_limited(): void {
		$this->limits( 5000 );

		$reply = $this->give( 'membership', '10', [ 'tier' => 'benefactor' ] );
		$this->assertTrue( $reply['success'], (string) ( $reply['data']['message'] ?? '' ) );
		$this->assertSame( [], $this->check_cart() );
	}

	// ─── Links ─────────────────────────────────────────────────────

	/** @dataProvider gift_types */
	public function test_a_link_is_held_to_the_limits( string $type ): void {
		foreach ( [ '5', '100001', '-20' ] as $amount ) {
			$this->follow( $type, [ 'sd_amount' => $amount ] );
			$this->assertTrue( WC()->cart->is_empty(), $amount );
			$this->assertNotEmpty( wc_get_notices( 'error' ), $amount );
			wc_clear_notices();
		}

		$this->follow( $type, [ 'sd_amount' => '10' ] );
		$this->assertFalse( WC()->cart->is_empty(), (string) wp_json_encode( wc_get_notices() ) );
	}

	// ─── The cart and checkout ─────────────────────────────────────

	/** @dataProvider gift_types */
	public function test_a_gift_already_in_the_cart_is_checked( string $type ): void {
		$this->put_in_cart( $type, [ 'skdon_product_type' => $type, 'skdon_custom_price' => 20.0 ] );
		$this->assertSame( [], $this->check_cart() );

		$this->limits( 25 );
		$errors = $this->check_cart();
		$this->assertCount( 1, $errors );
		$this->assertStringContainsString( 'minimum gift amount is $25.', $errors[0] );
	}

	public function test_a_gift_with_no_amount_is_checked_at_its_products_price(): void {
		// WooCommerce's own product page sends no amount: the gift is $10.
		$this->put_in_cart( 'donation', [] );
		$this->assertSame( [], $this->check_cart() );

		$this->limits( 25 );
		$this->assertCount( 1, $this->check_cart() );
	}

	public function test_other_products_are_not_checked(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Sticker' );
		$product->set_regular_price( '2' );
		WC()->cart->add_to_cart( $product->save() );

		$this->assertSame( [], $this->check_cart() );
	}
}
