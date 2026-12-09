<?php
/**
 * Amounts follow the store's currency settings on the server and in the
 * shared client config alike (#28), including the amounts the forms and
 * admin screens used to write as "$" and a number themselves (#125).
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\WC;

use Starter_Shelter\Core\Config;
use Starter_Shelter\Core\Membership_Length;
use WP_UnitTestCase;

use function Starter_Shelter\Helpers\format_amount_label;
use function Starter_Shelter\Helpers\format_currency;

final class CurrencyFormatTest extends WP_UnitTestCase {

	public function tear_down(): void {
		Config::delete_override( 'tiers', 'tiers' );
		parent::tear_down();
	}

	private function euro_store(): void {
		update_option( 'woocommerce_currency', 'EUR' );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		update_option( 'woocommerce_price_thousand_sep', '.' );
		update_option( 'woocommerce_price_num_decimals', '2' );
	}

	public function test_default_store_formats_dollars(): void {
		$this->assertSame( '$1,234.50', format_currency( 1234.5 ) );
		$this->assertSame( '-$50.00', format_currency( -50 ) );
	}

	public function test_a_euro_store_gets_its_symbol_position_and_separators(): void {
		$this->euro_store();
		$this->assertSame( "1.234,50\u{00A0}€", format_currency( 1234.5 ), 'Plain text: the &euro; entity and &nbsp; are decoded.' );
	}

	public function test_decimals_follow_the_store(): void {
		update_option( 'woocommerce_currency', 'JPY' );
		update_option( 'woocommerce_price_num_decimals', '0' );
		$this->assertSame( '¥1,235', format_currency( 1234.5 ) );
	}

	public function test_the_client_config_carries_the_same_settings(): void {
		$this->euro_store();
		\Starter_Shelter\Blocks\register_interactivity_config();
		$currency = wp_interactivity_config( 'shelterkit-donations' )['currency'];

		$this->assertSame( '€', $currency['symbol'], 'Decoded, or the client would print "&euro;".' );
		$this->assertSame( "%2\$s\u{00A0}%1\$s", $currency['format'] );
		$this->assertSame( ',', $currency['decimalSep'] );
		$this->assertSame( '.', $currency['thousandSep'] );
		$this->assertSame( 2, $currency['decimals'] );
	}

	public function test_donor_statistics_renders_in_the_store_currency(): void {
		$this->euro_store();
		$html = render_block( [ 'blockName' => 'shelter-donations/donor-stats', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [] ] );
		$this->assertStringContainsString( "0,00\u{00A0}€", $html );
		$this->assertStringNotContainsString( '$', $html );
	}

	public function test_a_label_drops_the_decimals_of_a_whole_amount_only(): void {
		$this->assertSame( '$25', format_amount_label( 25 ) );
		$this->assertSame( '$1,000', format_amount_label( 1000 ) );
		$this->assertSame( '$12.50', format_amount_label( 12.5 ), 'Rounded to $13 before.' );

		$this->euro_store();
		$this->assertSame( "25\u{00A0}€", format_amount_label( 25 ) );
		$this->assertSame( "12,50\u{00A0}€", format_amount_label( 12.5 ) );
	}

	/** @return array<string, array{string}> */
	public static function gift_forms(): array {
		return [
			'Donation Form' => [ 'donation-form' ],
			'Memorial Form' => [ 'memorial-form' ],
		];
	}

	/**
	 * @dataProvider gift_forms
	 */
	public function test_a_gift_form_writes_its_amounts_in_the_store_currency( string $block ): void {
		$this->euro_store();
		$html = do_blocks( "<!-- wp:shelter-donations/{$block} /-->" );

		$this->assertMatchesRegularExpression( '#>50\x{00A0}€</button>#u', $html, 'A preset amount.' );
		$this->assertMatchesRegularExpression( '#class="sd-custom-input"[^>]*>\s*<span class="sd-currency-symbol">€</span>#u', $html, 'The symbol follows the field, as the store writes it.' );
		$this->assertStringContainsString( "10\u{00A0}€ minimum", $html );
		$this->assertStringContainsString( "50,00\u{00A0}€", $html, 'The summary, as the script writes it.' );
		$this->assertStringNotContainsString( '$', $html );
	}

	/**
	 * @dataProvider gift_forms
	 */
	public function test_a_dollar_store_sees_its_forms_as_before( string $block ): void {
		$html = do_blocks( "<!-- wp:shelter-donations/{$block} /-->" );

		$this->assertStringContainsString( '>$50</button>', $html );
		$this->assertMatchesRegularExpression( '#<span class="sd-currency-symbol">\$</span>\s*<input[^>]*class="sd-custom-input"#', $html, 'The symbol leads the field.' );
		$this->assertStringContainsString( '$10 minimum', $html );
	}

	/**
	 * Both layouts, and Cards with and without its benefits.
	 *
	 * @return array<string, array{string}>
	 */
	public static function membership_layouts(): array {
		return [
			'Simple List' => [ '{"layout":"list"}' ],
			'Cards'       => [ '{"layout":"cards","showBenefits":true}' ],
			'Plain cards' => [ '{"layout":"cards"}' ],
		];
	}

	/**
	 * @dataProvider membership_layouts
	 */
	public function test_membership_prices_are_in_the_store_currency_with_their_cents( string $attributes ): void {
		$tiers                                   = Config::get_item( 'tiers', 'tiers' );
		$tiers['individual']['single']['amount'] = 12.5;
		Config::save_override( 'tiers', 'tiers', $tiers );
		$this->euro_store();

		$html = do_blocks( "<!-- wp:shelter-donations/membership-form {$attributes} /-->" );

		$this->assertStringContainsString( "12,50\u{00A0}€", $html, 'Rounded to 13 before.' );
		$this->assertStringContainsString( "25\u{00A0}€", $html );
		$this->assertStringNotContainsString( '$', $html );
	}

	/**
	 * @dataProvider membership_layouts
	 */
	public function test_a_membership_price_has_a_period_only_when_memberships_end( string $attributes ): void {
		$block  = "<!-- wp:shelter-donations/membership-form {$attributes} /-->";
		$period = str_contains( $attributes, 'cards' ) ? 'class="sd-price-period">/year<' : 'class="sd-tier-option-period">/yr<';
		$this->assertStringContainsString( $period, do_blocks( $block ) );

		update_option( 'starter_shelter_options', array_merge( (array) get_option( 'starter_shelter_options', [] ), [ Membership_Length::SETTING => Membership_Length::NO_EXPIRY ] ) );

		$html = do_blocks( $block );
		$this->assertStringNotContainsString( '/yr<', $html, 'The Simple List printed it regardless.' );
		$this->assertStringNotContainsString( '/year<', $html );
	}
}
