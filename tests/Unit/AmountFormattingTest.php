<?php
/**
 * No amount or count is formatted by hand (#125).
 *
 * Helpers\format_currency() follows the store's currency, and
 * Helpers\format_number() the site language's separators. Amounts written
 * as "$" and number_format() showed dollars in a store selling in euros, and
 * counts written with number_format() or toLocaleString( 'en-US' ) had
 * English separators in every language.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AmountFormattingTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	/** Where the formatting itself is done. */
	private const FORMATTERS = [
		'includes/core/helpers.php',
		'assets/js/stores/utils.js',
	];

	/** What writes an amount or a count by hand, and what to use instead. */
	private const HAND_FORMATTED = [
		'/\'\$\'\s*\.|"\$"\s*\./'                 => 'a "$" joined to an amount: use Helpers\format_currency()',
		'/>\$<\?php/'                             => 'a "$" before an amount in markup: use Helpers\format_currency() or format_amount_label()',
		'/>\$</'                                  => 'a "$" in markup: use Helpers\currency_symbol()',
		'/[\'"`]\$%|\$%[0-9]*\$?[sd]/'            => 'a "$" in a message: pass Helpers\format_currency() to %s',
		'/[\'"`]\$0[\'"`]/'                       => 'a fixed "$0": use format_currency( 0 )',
		'/\$\$\{|[\'"]\$[\'"]\s*\+/'              => 'a "$" joined to an amount in a script: use formatCurrency()',
		'/toLocaleString\(\s*[\'"]en/'            => 'English separators in a script: use formatNumber()',
		'/\bnumber_format\((?![^;]*,\s*\'\.\',\s*\'\'\s*\))/' => 'number_format(): use Helpers\format_number() for a count, format_currency() for an amount',
	];

	public function test_nothing_formats_an_amount_or_a_count_by_hand(): void {
		$found = [];
		foreach ( $this->shipped_files() as $path => $code ) {
			if ( in_array( $path, self::FORMATTERS, true ) ) {
				continue;
			}
			foreach ( explode( "\n", $code ) as $n => $line ) {
				foreach ( self::HAND_FORMATTED as $pattern => $instead ) {
					if ( preg_match( $pattern, $line ) ) {
						$found[] = sprintf( '%s:%d: %s', $path, $n + 1, $instead );
					}
				}
			}
		}
		$this->assertSame( [], $found );
	}

	public function test_the_guard_recognizes_each_form(): void {
		$samples = [
			"echo esc_html( '\$' . number_format( \$total, 2 ) );",
			'<span>$<?php echo $price; ?></span>',
			'<span class="sd-currency-symbol">$</span>',
			"sprintf( 'Price is \$%s.', \$price );",
			"return '\$0';",
			'`The minimum gift amount is $${ min }.`',
			"value.toLocaleString( 'en-US' )",
			'number_format( $count )',
		];
		foreach ( $samples as $sample ) {
			$matched = array_filter( array_keys( self::HAND_FORMATTED ), static fn ( string $pattern ): bool => 1 === preg_match( $pattern, $sample ) );
			$this->assertNotEmpty( $matched, $sample );
		}
		// A machine-readable amount, as the exports write it, is allowed.
		$this->assertSame( 0, preg_match( array_key_last( self::HAND_FORMATTED ), "number_format( \$gift['amount'], 2, '.', '' )," ) );
	}

	/** @return array<string, string> Every PHP and script file the plugin ships, by path. */
	private function shipped_files(): array {
		$out   = [];
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$path = substr( $file->getPathname(), strlen( self::ROOT ) + 1 );
			if ( preg_match( '/\.(php|js)$/', $path ) && ! preg_match( '#^(vendor|node_modules|build|tests|bin|assets-src|migration-scripts)/#', $path ) ) {
				$out[ $path ] = (string) file_get_contents( $file->getPathname() );
			}
		}
		return $out;
	}
}
