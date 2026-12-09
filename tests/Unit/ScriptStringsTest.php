<?php
/**
 * The scripts show text a site can translate (#124).
 *
 * The block stores are script modules, which can't load translations before
 * WordPress 7.0, so they read their text from the shared Interactivity config
 * (includes/blocks/register-stores.php) with utils.js's `__( key, fallback )`.
 * A key the config doesn't provide shows its English fallback on every site,
 * and ten didn't. Other scripts, the Memorial Wall's and some admin screens',
 * wrote English text without any translation call.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ScriptStringsTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	private const CONFIG = 'includes/blocks/register-stores.php';

	/** Literals that read as English but are not text a screen shows. */
	private const NOT_TEXT = [
		'use strict',
		'noopener noreferrer',
		// Key names.
		'Enter',
		'Escape',
		// Square's column names, and its default donation category: matched
		// against the export file, which Square writes in English.
		'Category',
		'Customer Name',
		'Date',
		'Donations',
		'Event Type',
		'Item',
		'Itemization Type',
		'Net Sales',
		'Payment ID',
		'Price Point Name',
		'Time',
		'Time Zone',
		'Transaction ID',
	];

	public function test_every_key_a_store_asks_for_is_provided(): void {
		$used = $this->used_keys();
		$this->assertNotEmpty( $used, 'No __( key ) calls found in the stores.' );

		$missing = array_values( array_diff( array_keys( $used ), $this->provided_keys() ) );
		$where   = array_map( static fn ( string $key ): string => $key . ' (' . implode( ', ', $used[ $key ] ) . ')', $missing );
		$this->assertSame( [], $where, 'Add these to the i18n array in ' . self::CONFIG . ', or the script shows its English fallback.' );
	}

	public function test_every_provided_key_is_used(): void {
		$unused = array_values( array_diff( $this->provided_keys(), array_keys( $this->used_keys() ) ) );
		$this->assertSame( [], $unused, 'No script asks for these; remove them from ' . self::CONFIG . '.' );
	}

	public function test_every_provided_string_is_translated(): void {
		$untranslated = [];
		foreach ( $this->config_entries() as $key => $value ) {
			if ( ! preg_match( "/^_[_nx]\\(.*'shelterkit-donations'\\s*\\)$/", $value ) ) {
				$untranslated[] = "{$key} => {$value}";
			}
		}
		$this->assertSame( [], $untranslated, "Wrap each in __(), _n() or _x() with the 'shelterkit-donations' text domain." );
	}

	public function test_a_store_asks_for_each_string_by_name(): void {
		$dynamic = [];
		foreach ( $this->store_files() as $path => $code ) {
			if ( str_ends_with( $path, '/utils.js' ) ) {
				continue; // Where __() and plural() are defined.
			}
			preg_match_all( "/(?<![\\w.])(?:__|plural)\\(\\s*(?!')[^)\\s]/", $this->strip_comments( $code ), $calls );
			foreach ( $calls[0] as $call ) {
				$dynamic[] = "{$path}: {$call}";
			}
		}
		$this->assertSame( [], $dynamic, 'Pass the key as a string literal, so this test can check it is provided.' );
	}

	public function test_no_script_shows_english_outside_a_translation_call(): void {
		$found = [];
		foreach ( $this->script_files() as $path => $code ) {
			// What a translation call or the console prints is not the problem.
			$code = preg_replace( '/(?<![\w.])(?:__|_n|_x|plural|console\.\w+|new Error)\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)/', '', $this->strip_comments( $code ) );
			preg_match_all( '/([\'"`])((?:(?!\1)[^\\\\\n]|\\\\.)*)\1/', (string) $code, $literals );
			foreach ( $literals[2] as $literal ) {
				if ( in_array( $literal, self::NOT_TEXT, true ) ) {
					continue;
				}
				// A number, or a template literal's ${ … }, as #.
				$text = (string) preg_replace( [ '/\$\{[^}]*\}/', '/\b\d+\b/' ], '#', $literal );
				// Words: a sentence or label ("Page # of #", "Pause"), a count
				// ("# candles"), or a fragment that continues one (" candles",
				// " records missing").
				if ( preg_match( "/^[A-Z][a-z']+(?: [a-zA-Z'#]+)+/", $text )
					|| preg_match( '/^[A-Z][a-z]+[.!?…]?$/u', $text )
					|| preg_match( '/^# [a-z]{2,}/', $text )
					|| preg_match( '/^ ?[a-z]+(?: [a-z]+)+[.…]?$/u', $text )
					|| preg_match( '/^ [a-z]{3,}[.…]?$/u', $text ) ) {
					$found[] = "{$path}: '{$literal}'";
				}
			}
		}
		$this->assertSame( [], $found, 'Translate it: wp.i18n in a classic script, the shared config in a store; or list it in NOT_TEXT if no one reads it.' );
	}

	/** @return array<string, string> Each i18n entry of the shared config: its key, and the PHP that gives its value. */
	private function config_entries(): array {
		$code  = (string) file_get_contents( self::ROOT . '/' . self::CONFIG );
		$start = strpos( $code, "'i18n' => [" );
		$this->assertNotFalse( $start, "No 'i18n' => [ in " . self::CONFIG . '.' );

		// The array, to its matching bracket.
		$depth = 0;
		$open  = strpos( $code, '[', $start );
		for ( $i = $open; $i < strlen( $code ); $i++ ) {
			$depth += ( '[' === $code[ $i ] ) - ( ']' === $code[ $i ] );
			if ( 0 === $depth ) {
				break;
			}
		}
		$array = substr( $code, $open + 1, $i - $open - 1 );

		preg_match_all( "/^\\s*'(\\w+)'\\s*=>\\s*(.+?),\\s*$/m", $array, $entries, PREG_SET_ORDER );
		$out = [];
		foreach ( $entries as $entry ) {
			$out[ $entry[1] ] = $entry[2];
		}
		return $out;
	}

	/** @return list<string> The keys the shared config provides. */
	private function provided_keys(): array {
		return array_keys( $this->config_entries() );
	}

	/** @return array<string, list<string>> Each key the stores ask for, and the files asking. */
	private function used_keys(): array {
		$used = [];
		foreach ( $this->store_files() as $path => $code ) {
			$code = $this->strip_comments( $code );
			preg_match_all( "/(?<![\\w.])__\\(\\s*'(\\w+)'/", $code, $plain );
			preg_match_all( "/(?<![\\w.])plural\\(\\s*'(\\w+)'\\s*,\\s*(?:'[^']*'|\"[^\"]*\")\\s*,\\s*'(\\w+)'/", $code, $plurals );
			foreach ( array_merge( $plain[1], $plurals[1], $plurals[2] ) as $key ) {
				$used[ $key ][] = $path;
			}
		}
		return array_map( 'array_unique', $used );
	}

	/** @return array<string, string> The scripts that take their text from the shared config, by path. */
	private function store_files(): array {
		$out = [];
		foreach ( $this->script_files() as $path => $code ) {
			if ( str_starts_with( $path, 'assets/js/stores/' ) || str_contains( $code, 'stores/utils.js' ) ) {
				$out[ $path ] = $code;
			}
		}
		$this->assertArrayHasKey( 'assets/js/stores/memorials.js', $out );
		return $out;
	}

	/** @return array<string, string> Every script the plugin ships, by path. */
	private function script_files(): array {
		$out = [];
		foreach ( [ 'assets/js/*.js', 'assets/js/stores/*.js', 'blocks/*/*.js' ] as $pattern ) {
			foreach ( glob( self::ROOT . '/' . $pattern ) ?: [] as $file ) {
				$out[ substr( $file, strlen( self::ROOT ) + 1 ) ] = (string) file_get_contents( $file );
			}
		}
		return $out;
	}

	private function strip_comments( string $code ): string {
		$code = (string) preg_replace( '#/\*.*?\*/#s', '', $code );
		return (string) preg_replace( '#(^|[^:\\\\])//[^\n]*#', '$1', $code );
	}
}
