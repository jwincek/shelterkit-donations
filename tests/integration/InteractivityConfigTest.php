<?php
/**
 * The shared Interactivity config reaches the page.
 *
 * It was hooked to `wp_interactivity_init`, an action nothing fires, so it was
 * never registered: every store read an empty config, formatted money as "$",
 * and built REST URLs from `undefined` (#28).
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use Starter_Shelter\Blocks\Form_State;
use WP_UnitTestCase;

final class InteractivityConfigTest extends WP_UnitTestCase {

	/**
	 * The Membership Form's name field has the server's texts until its
	 * script runs, then the script's (#172). A block theme renders the form
	 * before this config exists, so the two lists are kept apart.
	 */
	public function test_the_server_and_the_script_label_the_name_field_alike(): void {
		\Starter_Shelter\Blocks\register_interactivity_config();
		$i18n = wp_interactivity_config( 'shelterkit-donations' )['i18n'] ?? [];

		foreach ( [ 'businessName' => true, 'yourName' => false ] as $key => $business ) {
			$texts = Form_State::donor_name_texts( $business );
			$this->assertSame( $texts['label'], $i18n[ $key ] ?? null, $key );
			$this->assertSame( $texts['placeholder'], $i18n[ $key . 'Placeholder' ] ?? null, $key . 'Placeholder' );
			$this->assertSame( $texts['help'], $i18n[ $key . 'Help' ] ?? null, $key . 'Help' );
		}
	}

	public function test_the_server_and_the_script_word_the_memorial_form_alike(): void {
		\Starter_Shelter\Blocks\register_interactivity_config();
		$i18n = wp_interactivity_config( 'shelterkit-donations' )['i18n'] ?? [];

		foreach ( Form_State::memorial_texts() as $key => $text ) {
			$this->assertSame( $text, $i18n[ $key ] ?? null, $key );
		}
	}

	public function test_config_is_registered_on_a_front_end_page_load(): void {
		$this->assertNotFalse( has_action( 'wp_enqueue_scripts', 'Starter_Shelter\\Blocks\\register_interactivity_config' ) );

		do_action( 'wp_enqueue_scripts' );
		$config = wp_interactivity_config( 'shelterkit-donations' );

		$this->assertSame( rest_url( 'shelter-donations/v1/' ), $config['restUrl'] ?? null );
		$this->assertNotEmpty( $config['cartNonce'] ?? '' );
		$this->assertSame( '', $config['nonce'] ?? null, 'A REST nonce only for a logged-in visitor: a cached page keeps it after it dies (#88).' );
		$this->assertSame( '%1$s%2$s', $config['currency']['format'] ?? null, 'Without WooCommerce: "$1,234.50".' );
	}

	public function test_a_donor_whose_id_is_cached_still_gets_the_page(): void {
		$user  = self::factory()->user->create();
		$donor = self::factory()->post->create( [ 'post_type' => 'skdon_donor', 'post_status' => 'publish' ] );
		update_post_meta( $donor, '_skdon_user_id', $user );
		wp_set_current_user( $user );

		// What get_transient() returns on a later request when there is no
		// persistent object cache: the database's string. Returning it from
		// an ?int function under strict_types killed every front-end page
		// for the donor, mid-<head> (#42).
		set_transient( "skdon_donor_id_{$user}", (string) $donor, HOUR_IN_SECONDS );

		do_action( 'wp_enqueue_scripts' );

		$this->assertSame( $donor, wp_interactivity_config( 'shelterkit-donations' )['donorId'] ?? null );
	}
}
