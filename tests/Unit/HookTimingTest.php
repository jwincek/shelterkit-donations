<?php
/**
 * Every hook the plugin adds can fire (#119).
 *
 * Two ways a hook silently never ran:
 *
 * - `wp_interactivity_init` is not an action WordPress, WooCommerce or
 *   Gutenberg fires. The shared config (#28) and the stores' state seeding
 *   were both hooked to it.
 * - A file the main plugin file requires from an `init` callback is loaded
 *   while `init` is running, so an `init` hook it adds at that priority or
 *   lower is added too late. The memorials script module was registered
 *   that way and never was.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HookTimingTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	/** Actions the plugin once hooked that nothing fires. */
	private const NEVER_FIRED = [ 'wp_interactivity_init' ];

	public function test_no_hook_waits_on_an_action_nothing_fires(): void {
		$found = [];
		foreach ( $this->php_files() as $path => $code ) {
			foreach ( self::NEVER_FIRED as $action ) {
				if ( preg_match( "/add_(?:action|filter)\\(\\s*'" . preg_quote( $action, '/' ) . "'/", $code ) ) {
					$found[] = "{$path}: {$action}";
				}
			}
		}
		$this->assertSame( [], $found, 'Nothing fires these actions.' );
	}

	public function test_a_file_loaded_during_init_adds_no_init_hook_that_has_passed(): void {
		$main = (string) file_get_contents( self::ROOT . '/shelterkit-donations.php' );
		preg_match_all( "/add_action\\(\\s*'init',\\s*'(\\w+)'(?:,\\s*(\\d+))?/", $main, $hooks, PREG_SET_ORDER );
		$this->assertNotEmpty( $hooks, 'The main file loads its block files from init callbacks.' );

		$found = [];
		foreach ( $hooks as $hook ) {
			$loader   = $hook[1];
			$priority = (int) ( $hook[2] ?? 10 );
			if ( ! preg_match( '/function ' . $loader . '\(\)[^{]*\{(.*?)\n\}/s', $main, $body ) ) {
				continue;
			}
			preg_match_all( "/require_once STARTER_SHELTER_PATH \\. '([^']+)'/", $body[1], $files );
			foreach ( $files[1] as $file ) {
				$code = (string) file_get_contents( self::ROOT . '/' . $file );
				preg_match_all( "/add_action\\(\\s*'init',\\s*[^,)]+(?:,\\s*(\\d+))?/", $code, $late, PREG_SET_ORDER );
				foreach ( $late as $added ) {
					if ( (int) ( $added[1] ?? 10 ) <= $priority ) {
						$found[] = "{$file} (loaded by {$loader}() at init {$priority}): " . trim( $added[0] );
					}
				}
			}
		}
		$this->assertSame( [], $found, 'Call the function directly, or hook it from the main file.' );
	}

	/** @return array<string, string> Each PHP file the plugin ships, by path. */
	private function php_files(): array {
		$out   = [];
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$path = substr( $file->getPathname(), strlen( self::ROOT ) + 1 );
			if ( str_ends_with( $path, '.php' ) && ! preg_match( '#^(vendor|node_modules|build|tests|bin)/#', $path ) ) {
				$out[ $path ] = (string) file_get_contents( $file->getPathname() );
			}
		}
		return $out;
	}
}
