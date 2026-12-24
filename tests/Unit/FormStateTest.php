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
	 * The shared cases.
	 *
	 * @return array<string, mixed>
	 */
	private static function fixture(): array {
		return json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/form-state.json' ), true, 512, JSON_THROW_ON_ERROR );
	}

	/**
	 * One list of the shared cases, by its case names.
	 *
	 * @param string $kind The list's key in the fixture.
	 * @return array<string, array<int, mixed>>
	 */
	private static function cases( string $kind ): array {
		$cases = [];
		foreach ( self::fixture()[ $kind ] as $case ) {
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

	/** @return array<string, array<int, mixed>> */
	public static function memberships_for_the_cart(): array {
		return self::cases( 'membershipCanProceed' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function chosen_levels(): array {
		return self::cases( 'membershipTier' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function family_levels(): array {
		return self::cases( 'familyTier' );
	}

	/** @return array<string, array<int, mixed>> */
	public static function level_options(): array {
		return self::cases( 'tierSelected' );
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

	/**
	 * @dataProvider memberships_for_the_cart
	 *
	 * @param array<string, mixed> $form        The form's state.
	 * @param array<string, mixed> $context     The form's context.
	 * @param bool                 $can_proceed Whether the script turns Add to Cart on.
	 */
	public function test_a_membership_can_go_to_the_cart_with_a_level_and_a_business_name( array $form, array $context, bool $can_proceed ): void {
		$this->assertSame( $can_proceed, Form_State::membership_can_proceed( $form, $context ) );
	}

	/**
	 * @dataProvider chosen_levels
	 *
	 * @param array<string, mixed> $form  The form's state.
	 * @param string               $name  The level's name the summary shows.
	 * @param int|float            $price The level's price.
	 */
	public function test_the_summary_shows_the_chosen_level_of_the_forms_type( array $form, string $name, $price ): void {
		$tier = Form_State::selected_tier( $form, [ 'tiers' => self::fixture()['membershipTiers'] ] );
		$this->assertSame( $name, Form_State::tier_name( $tier ) );
		$this->assertSame( (float) $price, Form_State::tier_price( $tier ) );
	}

	/**
	 * @dataProvider family_levels
	 *
	 * @param array<string, mixed> $form   The form's state.
	 * @param bool                 $family Whether the script shows the family note.
	 */
	public function test_only_the_individual_family_level_asks_for_family_members( array $form, bool $family ): void {
		$this->assertSame( $family, Form_State::is_family_tier( $form ) );
	}

	/**
	 * @dataProvider level_options
	 *
	 * @param array<string, mixed> $form      The form's state.
	 * @param string               $tier_slug The option's slug.
	 * @param bool                 $selected  Whether the script shows it chosen.
	 */
	public function test_a_level_option_shows_chosen_for_the_forms_slug( array $form, string $tier_slug, bool $selected ): void {
		$this->assertSame( $selected, Form_State::is_tier_selected( $form, $tier_slug ) );
	}

	public function test_the_name_field_has_its_texts_for_a_business_or_an_individual(): void {
		$texts = self::fixture()['donorNameTexts'];
		$this->assertSame( $texts['business'], Form_State::donor_name_texts( true ) );
		$this->assertSame( $texts['individual'], Form_State::donor_name_texts( false ) );
	}
}
