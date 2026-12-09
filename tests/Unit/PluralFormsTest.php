<?php
/**
 * Counts a script writes use every plural form of the site's language (#130).
 *
 * The stores had a count's text for 1 and for 2 only, so in Polish every
 * count but 1 took the form for 2, and in French 0 took the plural.
 * Helpers\plural_forms() gives each form and the form each number from 0 to
 * 199 takes; utils.js plural() reads a larger number as 100 plus its last two
 * digits. These rules are gettext's Plural-Forms for each language.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

use function Starter_Shelter\Helpers\plural_forms;

final class PluralFormsTest extends TestCase {

	/** @return array<string, array{callable(int): int, int}> A language's rule (n → form), and how many forms it has. */
	public static function rules(): array {
		return [
			'English'   => [ static fn ( int $n ): int => (int) ( 1 !== $n ), 2 ],
			'French'    => [ static fn ( int $n ): int => (int) ( $n > 1 ), 2 ],
			'Polish'    => [ static fn ( int $n ): int => 1 === $n ? 0 : ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 10 || $n % 100 >= 20 ) ? 1 : 2 ), 3 ],
			'Czech'     => [ static fn ( int $n ): int => 1 === $n ? 0 : ( $n >= 2 && $n <= 4 ? 1 : 2 ), 3 ],
			'Slovenian' => [ static fn ( int $n ): int => 1 === $n % 100 ? 0 : ( 2 === $n % 100 ? 1 : ( 3 === $n % 100 || 4 === $n % 100 ? 2 : 3 ) ), 4 ],
			'Irish'     => [ static fn ( int $n ): int => 1 === $n ? 0 : ( 2 === $n ? 1 : ( $n < 7 ? 2 : ( $n < 11 ? 3 : 4 ) ) ), 5 ],
			'Arabic'    => [ static fn ( int $n ): int => 0 === $n ? 0 : ( 1 === $n ? 1 : ( 2 === $n ? 2 : ( $n % 100 >= 3 && $n % 100 <= 10 ? 3 : ( $n % 100 >= 11 ? 4 : 5 ) ) ) ), 6 ],
		];
	}

	/**
	 * @dataProvider rules
	 *
	 * @param callable(int): int $rule  The language's rule.
	 * @param int                $count How many forms it has.
	 */
	public function test_every_number_gets_the_form_its_language_gives_it( callable $rule, int $count ): void {
		// As _n() would answer: the translation's form for that number.
		$plural = plural_forms( static fn ( int $n ): string => "form {$rule( $n )}: %d" );

		$this->assertCount( $count, $plural['forms'] );
		$this->assertSame( 200, strlen( $plural['index'] ) );
		foreach ( [ ...range( 0, 1200 ), 9999, 10001, 123456 ] as $n ) {
			$this->assertSame( "form {$rule( $n )}: %d", $this->text_for( $plural, $n ), "The form for {$n}." );
		}
	}

	public function test_an_untranslated_count_keeps_its_english_forms(): void {
		$plural = plural_forms( static fn ( int $n ): string => 1 === $n ? '%d candle' : '%d candles' );

		$this->assertSame( [ '%d candles', '%d candle' ], $plural['forms'] );
		$this->assertSame( '%d candles', $this->text_for( $plural, 0 ) );
		$this->assertSame( '%d candle', $this->text_for( $plural, 1 ) );
		$this->assertSame( '%d candles', $this->text_for( $plural, 301 ) );
	}

	/**
	 * What utils.js plural() picks for a number.
	 *
	 * @param array{forms: list<string>, index: string} $plural From plural_forms().
	 */
	private function text_for( array $plural, int $n ): string {
		return $plural['forms'][ (int) $plural['index'][ $n < 200 ? $n : 100 + $n % 100 ] ];
	}
}
