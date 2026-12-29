<?php
/**
 * A paid order of only gifts and memberships can complete by itself.
 *
 * WooCommerce completes a paid order only when every line is virtual and
 * downloadable, so gifts stopped at Processing, as if something had to be
 * shipped. With the setting on they go straight to Completed.
 *
 * Payment is WooCommerce's own payment_complete(), which a gateway calls once
 * it has the money. No gateway is involved.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\Admin\Settings;
use Starter_Shelter\Core\Activator;
use WC_Order;
use WC_Product_Simple;
use WP_UnitTestCase;

final class CompleteGiftOrdersTest extends WP_UnitTestCase {

	private const OPTION = 'starter_shelter_options';

	public function set_up(): void {
		parent::set_up();
		delete_option( 'skdon_products_created' );
		Activator::maybe_create_products();
		update_option( self::OPTION, [ 'complete_gift_orders' => true ] );
	}

	// ─── Helpers ───────────────────────────────────────────────────

	/** One of the plugin's products, as it is bought: a variation. */
	private function gift( string $type ): \WC_Product {
		$product = wc_get_product( (int) get_option( 'skdon_' . $type . '_product_id' ) );
		return wc_get_product( $product->get_children()[0] );
	}

	private function shirt(): \WC_Product {
		$product = new WC_Product_Simple();
		$product->set_name( 'Shelter T-shirt' );
		$product->set_regular_price( '20' );
		$product->save();
		return $product;
	}

	/** An unpaid order for some products. */
	private function order( array $products, array $item_meta = [] ): WC_Order {
		$order = wc_create_order();
		$order->set_billing_first_name( 'Pat' );
		$order->set_billing_last_name( 'Donor' );
		$order->set_billing_email( 'pat.donor@example.test' );
		foreach ( $products as $product ) {
			$item = $order->get_item( $order->add_product( $product, 1 ) );
			foreach ( $item_meta as $key => $value ) {
				$item->add_meta_data( $key, $value, true );
			}
			$item->save();
		}
		$order->calculate_totals();
		$order->save();
		return $order;
	}

	private function status_once_paid( WC_Order $order ): string {
		$order->payment_complete();
		return wc_get_order( $order->get_id() )->get_status();
	}

	public static function types(): array {
		return [
			'donation'            => [ 'donation' ],
			'memorial'            => [ 'memorial' ],
			'membership'          => [ 'membership' ],
			'business membership' => [ 'business_membership' ],
		];
	}

	// ─── Tests ─────────────────────────────────────────────────────

	/** @dataProvider types */
	public function test_a_paid_gift_order_is_completed( string $type ): void {
		$this->assertSame( 'completed', $this->status_once_paid( $this->order( [ $this->gift( $type ) ] ) ) );
	}

	/** @dataProvider types */
	public function test_with_the_setting_off_it_stops_at_processing( string $type ): void {
		delete_option( self::OPTION );

		$this->assertSame( 'processing', $this->status_once_paid( $this->order( [ $this->gift( $type ) ] ) ) );
	}

	public function test_the_gift_is_recorded_once_and_one_order_email_is_sent(): void {
		$sent = [];
		foreach ( [ 'processing', 'completed' ] as $status ) {
			add_action( "woocommerce_order_status_{$status}", static function () use ( &$sent, $status ): void {
				$sent[] = $status;
			} );
		}
		$order = $this->order( [ $this->gift( 'donation' ) ] );
		$order->payment_complete();

		$this->assertSame( [ 'completed' ], $sent, 'Never at Processing on the way, which would send its email too.' );
		$this->assertCount( 1, get_posts( [
			'post_type'   => 'skdon_donation',
			'post_status' => 'any',
			'meta_key'    => '_skdon_wc_order_id',
			'meta_value'  => $order->get_id(),
		] ) );
		$this->assertNotNull( wc_get_order( $order->get_id() )->get_date_paid() );
	}

	public function test_an_order_with_something_to_ship_waits(): void {
		$this->assertSame( 'processing', $this->status_once_paid( $this->order( [ $this->gift( 'donation' ), $this->shirt() ] ) ) );
		$this->assertSame( 'processing', $this->status_once_paid( $this->order( [ $this->shirt() ] ) ) );
	}

	public function test_a_gift_product_a_site_ships_waits(): void {
		$membership = $this->gift( 'membership' );
		$membership->set_virtual( false );
		$membership->save();

		$this->assertSame( 'processing', $this->status_once_paid( $this->order( [ $membership ] ) ) );
	}

	public function test_an_order_asking_for_a_card_waits(): void {
		$memorial = [ '_skdon_product_type' => 'memorial', '_skdon_honoree_name' => 'Rex' ];

		$this->assertSame( 'processing', $this->status_once_paid( $this->order( [ $this->gift( 'memorial' ) ], $memorial + [ '_skdon_notify_family_send_card' => true ] ) ) );
		$this->assertSame( 'completed', $this->status_once_paid( $this->order( [ $this->gift( 'memorial' ) ], $memorial ) ) );
	}

	public function test_an_unpaid_order_is_not_completed(): void {
		$order = $this->order( [ $this->gift( 'donation' ) ] );
		$order->update_status( 'on-hold' );

		$this->assertSame( 'on-hold', wc_get_order( $order->get_id() )->get_status() );
	}

	// ─── New and existing sites ────────────────────────────────────

	public function test_it_is_on_for_a_new_site_only(): void {
		$traces = [ self::OPTION, Settings::VERSION_OPTION, 'skdon_products_created', 'skdon_donation_product_id' ];
		$clear  = static fn() => array_map( 'delete_option', $traces );

		$clear();
		Activator::activate();
		$this->assertTrue( Settings::get( 'complete_gift_orders' ) );
		Settings::maybe_upgrade();
		$this->assertTrue( Settings::get( 'complete_gift_orders' ), 'Still on after the first page load.' );

		foreach ( $traces as $trace ) {
			$clear();
			update_option( $trace, self::OPTION === $trace ? [ 'renewal_reminder_days' => 21 ] : 1 );
			Settings::set_up_new_site();
			$this->assertFalse( (bool) Settings::get( 'complete_gift_orders' ), "A site with $trace has had the plugin." );
		}
	}

	public function test_a_new_sites_choice_to_turn_it_off_survives_reactivation(): void {
		update_option( self::OPTION, [ 'complete_gift_orders' => false ] );
		Settings::set_up_new_site();

		$this->assertFalse( Settings::get( 'complete_gift_orders' ) );
	}
}
