<?php
/**
 * The shared Shelter Details code this plugin carries.
 *
 * includes/shelterkit/ is a copy of a shelterkit-profile release, and on a
 * site with several ShelterKit plugins only the newest copy runs. Since
 * profile 1.5.0 that copy puts the screen at Settings → Shelter Details
 * itself: no plugin registers it under its own menu, and the old addresses
 * lead to Settings.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use ShelterKit_Profile;
use ShelterKit_Profile_Versions;
use WP_UnitTestCase;

final class SharedProfileTest extends WP_UnitTestCase {

	private const MENU_GLOBALS = [ 'menu', 'submenu', '_registered_pages', '_parent_pages' ];

	/** @var array<string, mixed> */
	private array $saved_menus = [];

	public function set_up(): void {
		parent::set_up();

		foreach ( self::MENU_GLOBALS as $name ) {
			$this->saved_menus[ $name ] = $GLOBALS[ $name ] ?? null;
			$GLOBALS[ $name ]           = [];
		}
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down(): void {
		foreach ( $this->saved_menus as $name => $value ) {
			$GLOBALS[ $name ] = $value;
		}
		parent::tear_down();
	}

	public function test_this_plugin_registers_release_1_7_0(): void {
		$this->assertSame(
			STARTER_SHELTER_PATH . 'includes/shelterkit/class-shelterkit-profile.php',
			ShelterKit_Profile_Versions::registered()['1.7.0'] ?? null
		);
		$this->assertTrue( version_compare( ShelterKit_Profile::VERSION, '1.7.0', '>=' ) );
	}

	/**
	 * Before 1.5.0 this plugin hosted the screen in its own menu when its copy
	 * won. Now only the loaded copy registers it, under Settings.
	 */
	public function test_shelter_details_is_under_settings_not_the_donations_menu(): void {
		// The plugin adds its menu only in wp-admin, which tests are not.
		\Starter_Shelter\Admin\Menu::register_menu();
		do_action( 'admin_menu' );

		$settings  = array_column( $GLOBALS['submenu']['options-general.php'] ?? [], 2 );
		$donations = array_column( $GLOBALS['submenu'][ \Starter_Shelter\Admin\Menu::MENU_SLUG ] ?? [], 2 );

		$this->assertNotEmpty( $donations, 'the Donations menu must be there to check' );
		$this->assertContains( ShelterKit_Profile::PAGE, $settings );
		$this->assertNotContains( ShelterKit_Profile::PAGE, $donations );
		$this->assertSame( 1, array_count_values( $settings )[ ShelterKit_Profile::PAGE ] ?? 0, 'listed once' );
	}

	/**
	 * Bookmarks and links from earlier releases use the address under this
	 * plugin's menu. It must lead to Settings → Shelter Details.
	 */
	public function test_the_old_donations_address_leads_to_the_settings_screen(): void {
		global $plugin_page, $pagenow;
		$saved = [ $plugin_page, $pagenow ];

		$plugin_page = ShelterKit_Profile::PAGE; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test fixture, restored.
		$pagenow     = 'admin.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test fixture, restored.
		$old         = ShelterKit_Profile::moved_page_url();

		$pagenow = 'options-general.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test fixture, restored.
		$current = ShelterKit_Profile::moved_page_url();

		[ $plugin_page, $pagenow ] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test fixture, restored.

		$this->assertSame( admin_url( 'options-general.php?page=shelterkit-profile' ), $old );
		$this->assertNull( $current, 'the screen itself must not redirect' );
	}
}
