<?php
/**
 * Counts use the site language's separators, on the page and in the scripts
 * that update them (#125).
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_UnitTestCase;

use function Starter_Shelter\Helpers\format_number;

final class NumberFormatTest extends WP_UnitTestCase {

	/** @var array<string, string> */
	private array $saved_format;

	public function set_up(): void {
		parent::set_up();
		global $wp_locale;
		$this->saved_format = $wp_locale->number_format;
	}

	public function tear_down(): void {
		global $wp_locale;
		$wp_locale->number_format = $this->saved_format;
		parent::tear_down();
	}

	public function test_an_english_site_keeps_its_separators(): void {
		$this->assertSame( '1,234', format_number( 1234 ) );
		$this->assertSame( '12.5', format_number( 12.5, 1 ) );
	}

	public function test_a_count_uses_the_site_languages_separators_as_text(): void {
		global $wp_locale;
		// As WordPress sets them up for French: it stores a space as &nbsp;.
		$wp_locale->number_format = [
			'thousands_sep' => '&nbsp;',
			'decimal_point' => ',',
		];

		$this->assertSame( "1\u{00A0}234", format_number( 1234 ), 'Text, not HTML: a script context would show "&nbsp;".' );
		$this->assertSame( '12,5', format_number( 12.5, 1 ) );

		\Starter_Shelter\Blocks\register_interactivity_config();
		$this->assertSame(
			[
				'decimalSep'  => ',',
				'thousandSep' => "\u{00A0}",
			],
			wp_interactivity_config( 'shelterkit-donations' )['number'] ?? null,
			'The scripts format counts with the same separators.'
		);
	}
}
