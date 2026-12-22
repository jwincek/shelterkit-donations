<?php
/**
 * The My Account screens load their own stylesheet, with the tokens (#166).
 *
 * Their styles used to be added inline to woocommerce-general, so a theme
 * that leaves WooCommerce's styles out lost them too.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\WooCommerce\My_Account;
use WP_UnitTestCase;

final class MyAccountStylesTest extends WP_UnitTestCase {

	public function tear_down(): void {
		wp_dequeue_style( My_Account::STYLE_HANDLE );
		wp_deregister_style( My_Account::STYLE_HANDLE );
		delete_option( 'woocommerce_myaccount_page_id' );
		parent::tear_down();
	}

	public function test_the_account_page_loads_the_stylesheet_with_the_tokens(): void {
		$page = self::factory()->post->create(
			[
				'post_type'    => 'page',
				'post_title'   => 'My account',
				'post_content' => '[woocommerce_my_account]',
			]
		);
		update_option( 'woocommerce_myaccount_page_id', $page );
		$this->go_to( get_permalink( $page ) );
		$this->assertTrue( is_account_page() );

		My_Account::enqueue_styles();

		$this->assertTrue( wp_style_is( My_Account::STYLE_HANDLE, 'enqueued' ) );
		$style = wp_styles()->query( My_Account::STYLE_HANDLE );
		$this->assertSame( STARTER_SHELTER_URL . 'assets/css/my-account.css', $style->src );
		$this->assertContains( 'sd-tokens', $style->deps );
		$this->assertTrue( wp_style_is( 'sd-tokens', 'registered' ), 'The tokens are registered on init, before the screens enqueue them.' );
		$this->assertFalse( wp_styles()->get_data( 'woocommerce-general', 'after' ), 'Nothing is added inline to WooCommerce\'s stylesheet any more.' );
	}

	public function test_other_pages_do_not_load_it(): void {
		$this->go_to( home_url( '/' ) );

		My_Account::enqueue_styles();

		$this->assertFalse( wp_style_is( My_Account::STYLE_HANDLE, 'enqueued' ) );
	}
}
