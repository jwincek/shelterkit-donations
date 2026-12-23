<?php
/**
 * The Accent color of the form and wall blocks, and the colors a block writes
 * into a style attribute.
 *
 * The Donation, Membership and Memorial forms and the Memorial Wall take an
 * accent under Styles → Accent. A palette color is stored as its slug and a
 * custom one as a hex color. Either becomes --sd-accent on the block's
 * wrapper, which its stylesheet reads. With none chosen, nothing is set, and
 * the stylesheets fall back to the shared accent Shelter Details prints on
 * every page: the Brand color, or with none, the theme's button colors.
 *
 * Every color reaches the style attribute through
 * ShelterKit_Profile::block_color(), the Campaign blocks' progress-bar color
 * included. Before 4.1 that one was printed with esc_attr() alone, which lets
 * a `;` add declarations of its own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_UnitTestCase;
use function Starter_Shelter\Helpers\block_color;
use function Starter_Shelter\Helpers\brand_color;

final class AccentColorTest extends WP_UnitTestCase {

	private const BLOCKS = [
		'donation-form'   => 'sd-donation-form',
		'membership-form' => 'sd-membership-form',
		'memorial-form'   => 'sd-memorial-form',
		'memorial-wall'   => 'sd-memorial-wall',
	];

	/** The style attribute of the block's wrapper. */
	private function wrapper_style( string $block, array $attributes = [] ): string {
		$markup = '<!-- wp:shelter-donations/' . $block . ( $attributes ? ' ' . wp_json_encode( $attributes ) : '' ) . ' /-->';
		$tags   = new WP_HTML_Tag_Processor( do_blocks( $markup ) );
		$this->assertTrue( $tags->next_tag( [ 'class_name' => self::BLOCKS[ $block ] ] ), "{$block} rendered no wrapper." );
		return (string) $tags->get_attribute( 'style' );
	}

	public function test_a_palette_color_is_written_as_the_palettes_custom_property(): void {
		$this->assertSame( 'var(--wp--preset--color--accent-3)', block_color( 'accent-3', null ) );
		$this->assertSame( 'var(--wp--preset--color--vivid-red)', block_color( 'vividRed', null ), 'Slugs become kebab case, as core writes the property.' );
		$this->assertSame( 'var(--wp--preset--color--accent-3)', block_color( 'accent-3', '#123456' ), 'The slug wins, as in withColors().' );
	}

	public function test_a_custom_color_must_be_a_hex_color(): void {
		foreach ( [ '#abc', '#ABCD', '#b4235a', '#b4235a80' ] as $hex ) {
			$this->assertSame( $hex, block_color( null, $hex ) );
		}
		foreach ( [ 'red', 'rgb(1, 2, 3)', '#b4235a;position:fixed', '#12345', '', null, [ '#b4235a' ] ] as $not ) {
			$this->assertSame( '', block_color( null, $not ), wp_json_encode( $not ) . ' is not a hex color.' );
		}
	}

	public function test_a_slug_cannot_add_declarations(): void {
		$color = block_color( 'x);position:fixed;top:0', null );
		$this->assertStringNotContainsString( ';', $color );
		$this->assertSame( 1, substr_count( $color, '(' ), 'Only the var( it opens itself.' );
	}

	public function test_with_no_accent_chosen_a_block_sets_none(): void {
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$this->assertStringNotContainsString( '--sd-accent', $this->wrapper_style( $block ), $block );
		}
	}

	/**
	 * A block's own accent comes with a text color for it, which Shelter
	 * Details 1.7.0 works out for the page (shelterkit-profile#21). A yellow
	 * can't be text on white, so the text is a darker yellow. The suite's
	 * classic theme has no background color until one is set, and then no
	 * text color is known or written.
	 */
	public function test_a_blocks_own_accent_gets_text_that_reads_on_the_page(): void {
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$this->assertSame( [ '--sd-accent:#ffd60a' ], array_values( array_filter( $this->declarations( $this->wrapper_style( $block, [ 'customAccentColor' => '#ffd60a' ] ) ), static fn( string $d ): bool => str_starts_with( $d, '--sd-' ) ) ), "{$block}, no page colors known" );
		}

		set_theme_mod( 'background_color', 'ffffff' );
		$text = \ShelterKit_Profile::accent_text( '#ffd60a' );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $text );
		$this->assertNotSame( '#ffd60a', $text );

		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$declarations = $this->declarations( $this->wrapper_style( $block, [ 'customAccentColor' => '#ffd60a' ] ) );
			$this->assertContains( '--sd-accent:#ffd60a', $declarations, $block );
			$this->assertContains( '--sd-accent-text:' . $text, $declarations, $block );
		}
	}

	public function test_a_chosen_accent_reaches_each_blocks_wrapper(): void {
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$this->assertContains( '--sd-accent:var(--wp--preset--color--accent-3)', $this->declarations( $this->wrapper_style( $block, [ 'accentColor' => 'accent-3' ] ) ), $block );
			$this->assertContains( '--sd-accent:#b4235a', $this->declarations( $this->wrapper_style( $block, [ 'customAccentColor' => '#b4235a' ] ) ), $block );
			$this->assertStringNotContainsString( '--sd-accent', $this->wrapper_style( $block, [ 'customAccentColor' => '#b4235a;position:fixed' ] ), $block );
		}
	}

	/**
	 * The Brand color no longer goes on each block. Shelter Details, which
	 * this plugin carries at 1.7.0, prints it once as the shared accent.
	 */
	public function test_the_brand_color_is_printed_once_not_on_each_block(): void {
		\ShelterKit_Profile::save( [ 'brand_color' => '#B4235A' ] );
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$this->assertStringNotContainsString( '--sd-accent', $this->wrapper_style( $block ), $block );
		}

		$this->assertTrue( version_compare( \ShelterKit_Profile::VERSION, '1.6.0', '>=' ) );
		$this->assertStringContainsString( ':root{--shelterkit-accent:#b4235a;', $this->accent_style() );
	}

	public function test_a_blocks_own_accent_wins_over_the_brand_color(): void {
		\ShelterKit_Profile::save( [ 'brand_color' => '#b4235a' ] );
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$style = $this->wrapper_style( $block, [ 'accentColor' => 'accent-3' ] );
			$this->assertContains( '--sd-accent:var(--wp--preset--color--accent-3)', $this->declarations( $style ), $block );
			$this->assertStringNotContainsString( '#b4235a', $style, $block );
		}
	}

	public function test_a_stored_brand_color_that_is_not_a_hex_color_is_ignored(): void {
		// Written past the profile's sanitiser, as an import or another plugin could.
		update_option( \ShelterKit_Profile::OPTION, [ 'brand_color' => '#b4235a;position:fixed' ] );
		foreach ( array_keys( self::BLOCKS ) as $block ) {
			$this->assertStringNotContainsString( '--sd-accent', $this->wrapper_style( $block ), $block );
		}
		$this->assertStringNotContainsString( 'position', $this->accent_style() );
	}

	public function test_the_accent_and_the_blocks_own_styles_stay_separate_declarations(): void {
		// WordPress 6.9 joins the accent to the block's own styles with a bare
		// space, 7.0 and later with a `;`: either way each stays a declaration.
		$declarations = $this->declarations(
			$this->wrapper_style( 'donation-form', [ 'customAccentColor' => '#b4235a', 'style' => [ 'typography' => [ 'fontSize' => '24px' ] ] ] )
		);
		$this->assertContains( '--sd-accent:#b4235a', $declarations );
		$this->assertNotEmpty( array_filter( $declarations, static fn( string $d ): bool => str_starts_with( $d, 'font-size:' ) ) );
	}

	/** @return string[] The declarations of a style attribute, trimmed. */
	private function declarations( string $style ): array {
		return array_values( array_filter( array_map( 'trim', explode( ';', $style ) ) ) );
	}

	/** The inline style Shelter Details prints for the shared accent. */
	private function accent_style(): string {
		wp_styles()->remove( \ShelterKit_Profile::ACCENT_STYLE );
		\ShelterKit_Profile::enqueue_accent_style();
		return implode( '', (array) wp_styles()->get_data( \ShelterKit_Profile::ACCENT_STYLE, 'after' ) );
	}

	// ─── The stylesheets ───────────────────────────────────────────────────

	/**
	 * Every block stylesheet, the shared ones, and the My Account sub-menu's
	 * inline style.
	 *
	 * @return array<string, string> Contents, by path inside the plugin.
	 */
	private function sheets(): array {
		$paths  = array_merge(
			glob( STARTER_SHELTER_PATH . 'blocks/*/style.css' ),
			glob( STARTER_SHELTER_PATH . 'blocks/shared/*.css' ),
			[ STARTER_SHELTER_PATH . 'includes/woocommerce/class-my-account.php' ]
		);
		$sheets = [];
		foreach ( $paths as $path ) {
			$file            = substr( $path, strlen( STARTER_SHELTER_PATH ) );
			$sheets[ $file ] = $this->css( $file );
		}
		return $sheets;
	}

	private function css( string $file ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file inside this plugin.
		return (string) file_get_contents( STARTER_SHELTER_PATH . $file );
	}

	/**
	 * The shared accent replaces the theme's "primary" color, which the
	 * default themes don't have and Twenty Twenty-Three makes a light lime.
	 */
	public function test_no_stylesheet_reads_the_themes_primary_color(): void {
		foreach ( $this->sheets() as $file => $css ) {
			$this->assertStringNotContainsString( '--wp--preset--color--primary', $css, $file );
		}
	}

	/**
	 * Every rule that puts text on the accent takes the text color chosen
	 * for it, white or black, not a fixed white.
	 */
	public function test_text_on_the_accent_uses_the_text_chosen_for_it(): void {
		$on      = 'var(--sd-on-accent, var(--shelterkit-on-accent, #fff))';
		$checked = 0;
		// The accent itself, or its hover shade, not the light tint or the ring.
		foreach ( $this->sheets() as $file => $css ) {
			preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER );
			foreach ( $rules as $rule ) {
				if ( ! preg_match( '/background(?:-color)?\s*:[^;]*--(?:sd-accent(?:-dark)?|shelterkit-accent(?:-hover)?|sd-membership-color|sd-memorial-color|sd-amount-color)(?![\w-])/', $rule[2] ) ) {
					continue;
				}
				if ( ! preg_match( '/(?<![-\w])color\s*:\s*([^;]+);/', $rule[2], $color ) ) {
					continue;
				}
				$this->assertSame( $on, trim( $color[1] ), $file . ': ' . trim( $rule[1] ) );
				++$checked;
			}
		}
		$this->assertGreaterThanOrEqual( 11, $checked );
		$this->assertStringContainsString( ".sd-search-button svg {\n    width: 18px;\n    height: 18px;\n    color: {$on};", $this->css( 'blocks/memorial-wall/style.css' ) );
	}

	/** A block's own Accent keeps white text, which the Accent panel checks. */
	public function test_a_blocks_own_accent_keeps_white_text(): void {
		$this->assertMatchesRegularExpression(
			'/:is\(\.sd-donation-form, \.sd-membership-form, \.sd-memorial-form\)\[style\*="--sd-accent"\] \{\s*--sd-on-accent: #fff;\s*\}/',
			$this->css( 'blocks/shared/form-feedback.css' )
		);
		$this->assertMatchesRegularExpression(
			'/\.sd-memorial-wall\[style\*="--sd-accent"\] \{\s*--sd-on-accent: #fff;\s*\}/',
			$this->css( 'blocks/memorial-wall/style.css' )
		);
	}

	/**
	 * The submit buttons and the wall's Load More and Previous / Next are
	 * also theme buttons. Their rules win the tie with the theme's button
	 * style for the shared accent too, so the Brand color reaches them, and
	 * each var() ends in a color: an unset one would clear the background.
	 */
	public function test_buttons_take_the_shared_accent_over_the_themes_button_style(): void {
		$forms = $this->css( 'blocks/shared/form-feedback.css' );
		$wall  = $this->css( 'blocks/memorial-wall/style.css' );

		$this->assertStringContainsString( ":is(.sd-donation-form, .sd-membership-form, .sd-memorial-form) .sd-submit-button {\n    background: var(--sd-accent, var(--shelterkit-accent, #2271b1));", $forms );
		$this->assertStringContainsString( ":is(.sd-donation-form, .sd-membership-form, .sd-memorial-form) .sd-submit-button:hover:not(:disabled) {\n    background: var(--sd-accent-dark, var(--shelterkit-accent-hover, #135e96));", $forms );
		$this->assertStringContainsString( ".sd-memorial-wall :is(.sd-load-more, .sd-pagination-link) {\n    background: var(--sd-accent, var(--shelterkit-accent, #2271b1));", $wall );
		$this->assertStringContainsString( ".sd-memorial-wall :is(.sd-load-more, .sd-pagination-link):hover:not(:disabled) {\n    background: var(--sd-accent-dark, var(--shelterkit-accent-hover, #135e96));", $wall );
		foreach ( [ $forms, $wall ] as $css ) {
			$this->assertDoesNotMatchRegularExpression( '/background:\s*var\(--sd-accent(?:-dark)?\);/', $css );
		}
	}

	/**
	 * The light tint and the focus ring mix the shared accent when a block
	 * has no Accent of its own, and the Membership and Memorial forms' colors
	 * give way to it, as the Brand color did before. The tint mixes with the
	 * theme's base, so it stays dark on a dark theme (#139), and with no
	 * accent at all every block falls back to the same blue.
	 */
	public function test_the_shades_and_the_forms_own_colors_follow_the_shared_accent(): void {
		foreach ( self::BLOCKS as $block => $wrapper ) {
			$css = $this->css( "blocks/{$block}/style.css" );
			$this->assertStringContainsString( '--sd-accent-light: color-mix(in srgb, var(--sd-accent, var(--shelterkit-accent)) 10%, var(--wp--preset--color--base, #fff));', $css, $block );
			$this->assertStringContainsString( '--sd-accent-ring: color-mix(in srgb, var(--sd-accent, var(--shelterkit-accent)) 10%, transparent);', $css, $block );
		}
		$this->assertStringContainsString( '--sd-membership-color: var(--sd-accent, var(--shelterkit-accent, #2271b1));', $this->css( 'blocks/membership-form/style.css' ) );
		$this->assertStringContainsString( '--sd-memorial-color: var(--sd-accent, var(--shelterkit-accent, #2271b1));', $this->css( 'blocks/memorial-form/style.css' ) );
	}

	/**
	 * The Contribution Tabs' active tab follows the shared accent (#144): its
	 * underline and focus ring in the accent, and its text, on the page and
	 * in the editor, in the accent mixed with the text color (#165).
	 */
	public function test_the_contribution_tabs_follow_the_shared_accent(): void {
		$css = $this->css( 'blocks/contribution-tabs/style.css' );

		$this->assertSame( 3, substr_count( $css, 'var(--shelterkit-accent, #2271b1)' ), 'The active tab\'s underline and focus ring, and the editor\'s underline.' );
		$this->assertSame( 3, substr_count( $css, '#2271b1' ), 'The default blue only where there is no accent at all.' );
		$this->assertStringContainsString( ".sd-tab-button.sd-tab-active {\n    color: var(--sd-accent-text);", $css );
		$this->assertStringContainsString( ".sd-tabs-editor-tab.sd-tab-active {\n    color: var(--sd-accent-text);", $css );
	}

	public function test_the_deprecated_helpers_hand_over_to_shelter_details(): void {
		\ShelterKit_Profile::save( [ 'brand_color' => '#B4235A' ] );

		$this->assertSame( '#b4235a', brand_color() );
		$this->assertSame( \ShelterKit_Profile::block_color( 'vividRed', null ), block_color( 'vividRed', null ) );
	}

	public function test_a_progress_bar_color_cannot_add_declarations(): void {
		$term = wp_insert_term( 'Winter Warmth', 'skdon_campaign' );
		$id   = (int) $term['term_id'];
		update_term_meta( $id, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $id, '_skdon_goal', 1000 );
		$evil = '#123456;position:fixed;inset:0';

		$card = do_blocks( '<!-- wp:shelter-donations/campaign-card ' . wp_json_encode( [ 'campaignId' => $id, 'progressBarColor' => $evil ] ) . ' /-->' );
		$bar  = do_blocks( '<!-- wp:shelter-donations/campaign-progress ' . wp_json_encode( [ 'campaignId' => $id, 'progressBarColor' => $evil ] ) . ' /-->' );
		foreach ( [ $card, $bar ] as $html ) {
			$this->assertStringNotContainsString( 'position:fixed', $html );
			$this->assertStringContainsString( '#059669', $html, 'An invalid color falls back to the default.' );
		}

		$card = do_blocks( '<!-- wp:shelter-donations/campaign-card ' . wp_json_encode( [ 'campaignId' => $id, 'progressBarColor' => '#7c3aed' ] ) . ' /-->' );
		$this->assertStringContainsString( '--sd-progress-color: #7c3aed', $card );
	}
}
