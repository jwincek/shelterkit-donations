<?php
/**
 * Every script module the blocks load has a URL that changes with its file
 * (#136).
 *
 * The blocks' view.js files loaded with a version, but they imported the
 * stores by relative path, and so without one. After an update a browser
 * could pair a new view.js or store with the old copy of utils.js it had
 * kept. Three of 4.2.2's scripts import functions 4.2.1's utils.js doesn't
 * export, so the browser refused them: the Donation, Memorial and
 * Membership Forms, the Memorial Wall and Donor Stats did nothing until the
 * old copy expired. The stores are now registered modules, imported by ID,
 * and the import map gives each one its file's version.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_Block_Type_Registry;
use WP_UnitTestCase;

use function Starter_Shelter\Blocks\script_modules;

final class ScriptModulesTest extends WP_UnitTestCase {

	private const INTERACTIVITY = '@wordpress/interactivity';

	/**
	 * The modules a file imports, statically and dynamically.
	 *
	 * @return array{static: list<string>, dynamic: list<string>}
	 */
	private static function imports( string $file ): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a script inside this plugin.
		$src = (string) file_get_contents( $file );
		// Comments mention imports in prose; strings never do here.
		$src = (string) preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', $src );

		preg_match_all( '/\bimport\s+(?:[\w$\s{},*]+?\s+from\s+)?[\'"]([^\'"]+)[\'"]/', $src, $static );
		preg_match_all( '/\bimport\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $src, $dynamic );

		$static  = array_values( array_unique( $static[1] ) );
		$dynamic = array_values( array_unique( $dynamic[1] ) );
		sort( $static );
		sort( $dynamic );

		return [
			'static'  => $static,
			'dynamic' => $dynamic,
		];
	}

	/**
	 * Every module the plugin's blocks load: each block's view.js, with the
	 * dependencies its view.asset.php declares, and each shared module.
	 *
	 * @return array<string, array{src: string, deps: list<string>}>
	 */
	private static function all_modules(): array {
		require_once dirname( __DIR__, 2 ) . '/includes/blocks/script-modules.php';

		$modules = [];
		foreach ( glob( dirname( __DIR__, 2 ) . '/blocks/*/view.asset.php' ) as $asset_file ) {
			$block             = basename( dirname( $asset_file ) );
			$asset             = require $asset_file;
			$modules[ $block ] = [
				'src'  => "blocks/{$block}/view.js",
				'deps' => $asset['dependencies'],
			];
		}

		return $modules + script_modules();
	}

	/** @return array<string, array{string}> */
	public static function modules(): array {
		$cases = [];
		foreach ( array_keys( self::all_modules() ) as $name ) {
			$cases[ $name ] = [ $name ];
		}
		return $cases;
	}

	/**
	 * @dataProvider modules
	 */
	public function test_a_module_declares_exactly_what_it_imports( string $name ): void {
		$module = self::all_modules()[ $name ];
		$file   = STARTER_SHELTER_PATH . $module['src'];
		$this->assertFileExists( $file );

		$imports = self::imports( $file );
		foreach ( array_merge( $imports['static'], $imports['dynamic'] ) as $specifier ) {
			$this->assertDoesNotMatchRegularExpression( '#^(\.|/|https?:)#', $specifier, "{$module['src']} imports {$specifier} by path, so without a version. Import it by its ID from script_modules()." );
		}

		$declared = $module['deps'];
		sort( $declared );
		$this->assertSame( $declared, $imports['static'], "{$module['src']}: its imports and its declared dependencies differ. The import map lists only declared modules, so an undeclared import fails." );
		$this->assertSame( [], $imports['dynamic'], "{$module['src']}: declare a dynamic import as one (['id' => …, 'import' => 'dynamic'])." );
	}

	public function test_every_import_names_a_module_that_is_registered(): void {
		$registered = array_merge( array_keys( script_modules() ), [ self::INTERACTIVITY ] );

		foreach ( self::all_modules() as $module ) {
			$imports = self::imports( STARTER_SHELTER_PATH . $module['src'] );
			foreach ( $imports['static'] as $specifier ) {
				$this->assertContains( $specifier, $registered, "{$module['src']} imports {$specifier}, which nothing registers." );
			}
		}
	}

	/** @return array<string, array{string}> */
	public static function blocks_with_scripts(): array {
		$cases = [];
		foreach ( glob( dirname( __DIR__, 2 ) . '/blocks/*/view.asset.php' ) as $asset_file ) {
			$block           = basename( dirname( $asset_file ) );
			$cases[ $block ] = [ $block ];
		}
		return $cases;
	}

	/**
	 * Run where the block editor runs it: the editor renders blocks, and so
	 * enqueues their scripts, without the front end's wp_enqueue_scripts.
	 *
	 * @dataProvider blocks_with_scripts
	 */
	public function test_everything_a_block_script_loads_has_a_versioned_url( string $block ): void {
		$this->assertSame( 0, did_action( 'wp_enqueue_scripts' ) );

		$type = WP_Block_Type_Registry::get_instance()->get_registered( "shelter-donations/{$block}" );
		$this->assertNotNull( $type, $block );
		$this->assertCount( 1, $type->view_script_module_ids, $block );
		$id = $type->view_script_module_ids[0];

		wp_enqueue_script_module( $id );
		$map = $this->import_map();
		wp_dequeue_script_module( $id );

		// Everything view.js loads, following each store's own imports.
		$seen  = [];
		$queue = [ "blocks/{$block}/view.js" ];
		while ( $queue ) {
			$src = array_shift( $queue );
			foreach ( self::imports( STARTER_SHELTER_PATH . $src )['static'] as $specifier ) {
				$this->assertArrayHasKey( $specifier, $map, "{$src} imports {$specifier}, which the import map doesn't list. By path it loads without a version; by an ID nothing declares, it fails." );
				if ( isset( $seen[ $specifier ] ) || ! isset( script_modules()[ $specifier ] ) ) {
					continue;
				}
				$seen[ $specifier ] = true;
				$store              = script_modules()[ $specifier ]['src'];
				$this->assertSame(
					STARTER_SHELTER_URL . $store . '?ver=' . filemtime( STARTER_SHELTER_PATH . $store ),
					$map[ $specifier ],
					"{$specifier}'s URL must change when its file does."
				);
				$queue[] = $store;
			}
		}
	}

	/** @return array<string, string> The printed import map's entries. */
	private function import_map(): array {
		$html = get_echo( [ wp_script_modules(), 'print_import_map' ] );
		$this->assertMatchesRegularExpression( '#<script[^>]*type="importmap"[^>]*>(.*?)</script>#s', $html );
		preg_match( '#<script[^>]*type="importmap"[^>]*>(.*?)</script>#s', $html, $m );
		$json = json_decode( trim( $m[1] ), true );
		return $json['imports'] ?? [];
	}
}
