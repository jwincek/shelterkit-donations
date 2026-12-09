<?php
/**
 * Every script that translates its text loads its translations (#110).
 *
 * WordPress prints a script's translations only for a handle given a text
 * domain with wp_set_script_translations(). The Import / Export and Legacy
 * Order Sync screens never were, so their strings reached the POT and
 * translators but never the screen. Block editor scripts get the call from
 * core, because each edit.asset.php lists wp-i18n; every other script needs
 * its own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ScriptTranslationsTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	/** Script files that use wp.i18n but that nothing loads, and why. */
	private const NOT_LOADED = [
		// Parked; see the note in includes/blocks/register-editor.php.
		'assets/js/memorial-panel.js',
	];

	public function test_every_script_that_depends_on_wp_i18n_sets_its_translations(): void {
		$calls = $this->script_calls();
		$this->assertNotEmpty( $calls, 'No wp_enqueue_script() or wp_register_script() calls found.' );

		$missing = [];
		foreach ( $calls as $call ) {
			if ( ! $call['i18n'] ) {
				continue;
			}
			$set = sprintf( "/wp_set_script_translations\\(\\s*'%s'\\s*,\\s*'shelterkit-donations'\\s*\\)/", preg_quote( $call['handle'], '/' ) );
			if ( ! preg_match( $set, $this->shipped_php() ) ) {
				$missing[] = $call['handle'] . ' (' . $call['where'] . ')';
			}
		}
		$this->assertSame( [], $missing, "Call wp_set_script_translations( '<handle>', 'shelterkit-donations' ) after loading it." );
	}

	public function test_every_script_file_that_uses_wp_i18n_is_loaded_with_it(): void {
		$loaded = [];
		foreach ( $this->script_calls() as $call ) {
			if ( null !== $call['src'] && $call['i18n'] ) {
				$loaded[] = $call['src'];
			}
		}

		$found = [];
		foreach ( [ 'assets/js', 'blocks/shared' ] as $dir ) {
			foreach ( glob( self::ROOT . '/' . $dir . '/*.js' ) ?: [] as $file ) {
				$relative = $dir . '/' . basename( $file );
				if ( ! str_contains( (string) file_get_contents( $file ), 'wp.i18n' ) || in_array( $relative, self::NOT_LOADED, true ) ) {
					continue;
				}
				if ( ! in_array( $relative, $loaded, true ) ) {
					$found[] = $relative;
				}
			}
		}
		$this->assertSame( [], $found, 'Load it with wp-i18n among its dependencies, or list it in NOT_LOADED.' );
	}

	/**
	 * The plugin's wp_enqueue_script() and wp_register_script() calls with a
	 * literal handle and a source file.
	 *
	 * @return array<int, array{handle: string, src: ?string, i18n: bool, where: string}>
	 */
	private function script_calls(): array {
		$calls = [];
		foreach ( $this->php_files() as $relative => $code ) {
			$offset = 0;
			while ( preg_match( '/\bwp_(?:enqueue|register)_script\(/', $code, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
				$start  = $match[0][1] + strlen( $match[0][0] );
				$args   = $this->arguments( $code, $start );
				$offset = $start;
				// One argument enqueues a handle someone else registered.
				if ( ! preg_match( "/^\\s*'([^']+)'\\s*,/", $args, $handle ) ) {
					continue;
				}
				preg_match( "#'((?:assets/js|blocks)/[^']+\\.js)'#", $args, $src );
				$calls[] = [
					'handle' => $handle[1],
					'src'    => $src[1] ?? null,
					'i18n'   => str_contains( $args, "'wp-i18n'" ),
					'where'  => $relative . ':' . ( substr_count( substr( $code, 0, $start ), "\n" ) + 1 ),
				];
			}
		}
		return $calls;
	}

	/** The text between a call's parentheses, from just after the opening one. */
	private function arguments( string $code, int $start ): string {
		$depth = 1;
		$quote = null;
		$length = strlen( $code );
		for ( $i = $start; $i < $length; $i++ ) {
			$char = $code[ $i ];
			if ( null !== $quote ) {
				if ( '\\' === $char ) {
					++$i;
				} elseif ( $char === $quote ) {
					$quote = null;
				}
				continue;
			}
			if ( "'" === $char || '"' === $char ) {
				$quote = $char;
			} elseif ( '(' === $char ) {
				++$depth;
			} elseif ( ')' === $char && 0 === --$depth ) {
				return substr( $code, $start, $i - $start );
			}
		}
		return substr( $code, $start );
	}

	/** @return array<string, string> Shipped PHP, by path from the plugin root. */
	private function php_files(): array {
		$files = [ 'shelterkit-donations.php' => (string) file_get_contents( self::ROOT . '/shelterkit-donations.php' ) ];
		foreach ( [ 'includes', 'blocks' ] as $dir ) {
			$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . '/' . $dir, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file ) {
				if ( 'php' === $file->getExtension() ) {
					$path           = str_replace( '\\', '/', $file->getPathname() );
					$relative       = substr( $path, strpos( $path, '/' . $dir . '/' ) + 1 );
					$files[ $relative ] = (string) file_get_contents( $path );
				}
			}
		}
		ksort( $files );
		return $files;
	}

	private function shipped_php(): string {
		static $all = null;
		return $all ??= implode( "\n", $this->php_files() );
	}
}
