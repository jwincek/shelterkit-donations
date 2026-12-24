<?php
/**
 * The forms' server state matches what their scripts work out (#172).
 *
 * WordPress processes an interactive block's directives on the server, and
 * Form_State gives it the values the form stores' getters compute. If the two
 * disagree, the page arrives showing one thing and changes when the script
 * runs: a gift summary with another amount, or an Add to Cart button that
 * turns on or off by itself. The cases are in tests/fixtures/form-state.json,
 * which tests/js/form-state.test.mjs checks the scripts against.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Starter_Shelter\Blocks\Form_State;

require_once dirname( __DIR__, 2 ) . '/includes/blocks/class-form-state.php';

final class FormStateTest extends TestCase {

	/**
	 * One list of the shared cases, by its case names.
	 *
	 * @param string $kind The list's key in the fixture.
	 * @return array<string, array<int, mixed>>
	 */
	private static function cases( string $kind ): array {
		$fixture = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/form-state.json' ), true, 512, JSON_THROW_ON_ERROR );
		$cases   = [];
		foreach ( $fixture[ $kind ] as $case ) {
			$name           = $case['case'];
			unset( $case['case'] );
			$cases[ $name ] = array_values( $case );
		}
		return $cases;
	}

	/** @return array<string, array<int, mixed>> */
	public static function typed_amounts(): array {
		return self::cases( 'parseAmount' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function gifts(): array {
		return self::cases( 'amount' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function gifts_for_the_cart(): array {
		return self::cases( 'canProceed' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function preset_buttons(): array {
		return self::cases( 'isAmountSelected' );
	}

	/**
	 * @dataProvider typed_amounts
	 *
	 * @param mixed     $typed  The custom amount field's value.
	 * @param int|float $amount What parseAmount() reads it as.
	 */
	public function test_a_typed_amount_reads_as_the_script_reads_it( $typed, $amount ): void {
		$this->assertSame( (float) $amount, Form_State::parse_amount( $typed ) );
	}

	/**
	 * @dataProvider gifts
	 *
	 * @param array<string, mixed> $form   The form's state.
	 * @param int|float            $amount The gift the script works out.
	 */
	public function test_the_gift_is_the_chosen_amount_else_the_typed_one( array $form, $amount ): void {
		$this->assertSame( (float) $amount, Form_State::amount( $form ) );
	}

	/**
	 * @dataProvider gifts_for_the_cart
	 *
	 * @param int|float            $amount      The gift.
	 * @param array<string, mixed> $context     The form's context.
	 * @param bool                 $can_proceed Whether the script turns Add to Cart on.
	 */
	public function test_a_gift_can_go_to_the_cart_from_the_minimum_up_with_a_product( $amount, array $context, bool $can_proceed ): void {
		$this->assertSame( $can_proceed, Form_State::amount_can_proceed( (float) $amount, $context ) );
	}

	/**
	 * @dataProvider preset_buttons
	 *
	 * @param array<string, mixed> $form          The form's state.
	 * @param int|float|null       $button_amount The button's amount.
	 * @param bool                 $selected      Whether the script shows it chosen.
	 */
	public function test_a_preset_button_shows_chosen_only_for_its_amount_with_nothing_typed( array $form, $button_amount, bool $selected ): void {
		$this->assertSame( $selected, Form_State::is_amount_selected( $form, $button_amount ) );
	}
}
