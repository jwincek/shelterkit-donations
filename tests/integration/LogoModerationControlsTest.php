<?php
/**
 * The Logo Moderation screen's checkboxes and Bulk Actions have names, and
 * the checkboxes are big enough to hit (#191).
 *
 * Each card's checkbox sat in a label with no text, so a screen reader
 * announced "checkbox, not checked" with no way to tell which logo it
 * selects. It was also WordPress's 16px checkbox, over the thumbnail's
 * link, below the 24px minimum target size. The Bulk Actions dropdown had
 * no label either.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use ReflectionMethod;
use Starter_Shelter\Admin\Logo_Moderation;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

final class LogoModerationControlsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down(): void {
		unset( $_GET['status'] );
		parent::tear_down();
	}

	/**
	 * A business membership with a logo waiting for review.
	 */
	private function pending_logo( string $business ): int {
		$logo = self::factory()->attachment->create( [ 'post_mime_type' => 'image/png' ] );
		$id   = self::factory()->post->create( [ 'post_type' => 'skdon_membership', 'post_status' => 'publish' ] );
		update_post_meta( $id, '_skdon_membership_type', 'business' );
		update_post_meta( $id, '_skdon_logo_attachment_id', $logo );
		update_post_meta( $id, '_skdon_business_name', $business );
		update_post_meta( $id, '_skdon_tier', 'business-gold' );
		return $id;
	}

	private function page(): string {
		$_GET['status'] = 'pending';
		ob_start();
		Logo_Moderation::render_page();
		return (string) ob_get_clean();
	}

	/**
	 * Each card checkbox's name, by membership ID: the text of the label
	 * around it.
	 *
	 * @return array<int, string>
	 */
	private function checkbox_names( string $page ): array {
		preg_match_all( '#<label class="sd-logo-checkbox">(.*?)</label>#s', $page, $labels );
		$names = [];
		foreach ( $labels[1] as $label ) {
			$tags = new WP_HTML_Tag_Processor( $label );
			$this->assertTrue( $tags->next_tag( 'input' ), 'Each label holds its checkbox.' );
			$names[ (int) $tags->get_attribute( 'value' ) ] = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $label ), ENT_QUOTES ) ) );
		}
		return $names;
	}

	public function test_each_card_checkbox_is_named_after_its_business(): void {
		$bakery = $this->pending_logo( 'Corner Bakery' );
		$books  = $this->pending_logo( 'Riverside Books' );

		$names = $this->checkbox_names( $this->page() );
		ksort( $names );

		$this->assertSame(
			[
				$bakery => 'Select Corner Bakery',
				$books  => 'Select Riverside Books',
			],
			$names
		);
	}

	public function test_the_checkbox_name_is_hidden_text_escaped_and_translated(): void {
		$id        = $this->pending_logo( 'Fish & "Chips"' );
		$translate = static function ( string $translation, string $text, string $domain ): string {
			return 'shelterkit-donations' === $domain && 'Select %s' === $text ? 'Choisir %s' : $translation;
		};
		add_filter( 'gettext', $translate, 10, 3 );
		try {
			$page = $this->page();
		} finally {
			remove_filter( 'gettext', $translate, 10 );
		}

		$this->assertSame( [ $id => 'Choisir Fish & "Chips"' ], $this->checkbox_names( $page ) );
		$this->assertStringNotContainsString( 'Fish & "Chips"', $page, 'The business name is escaped.' );
		$this->assertMatchesRegularExpression(
			'#<label class="sd-logo-checkbox">\s*<input[^>]*>\s*<span class="screen-reader-text">#',
			$page,
			'The name is hidden text, so the card looks the same.'
		);
	}

	public function test_bulk_actions_has_a_label(): void {
		$this->pending_logo( 'Corner Bakery' );
		$page = $this->page();

		$tags = new WP_HTML_Tag_Processor( $page );
		$this->assertTrue( $tags->next_tag( [ 'tag_name' => 'select' ] ) );
		$this->assertSame( 'bulk_action', $tags->get_attribute( 'name' ) );
		$id = (string) $tags->get_attribute( 'id' );
		$this->assertNotSame( '', $id, 'Bulk Actions has an id for its label.' );

		$this->assertSame(
			1,
			preg_match( '#<label for="' . preg_quote( $id, '#' ) . '"[^>]*>(.*?)</label>#s', $page, $label ),
			'A label points at Bulk Actions.'
		);
		$this->assertSame( 'Select bulk action', trim( $label[1] ) );
	}

	public function test_the_checkbox_is_at_least_24px_square(): void {
		$styles = $this->rules();

		$this->assertArrayHasKey( '.sd-logo-checkbox input[type="checkbox"]', $styles, 'The rule outranks WordPress admin\'s own checkbox rule.' );
		$box = $styles['.sd-logo-checkbox input[type="checkbox"]'];
		foreach ( [ 'width', 'height', 'min-width' ] as $property ) {
			$this->assertArrayHasKey( $property, $box );
			$this->assertGreaterThanOrEqual( 24.0, $this->px( $box[ $property ] ), "The checkbox's {$property} is at least 24px." );
		}

		// The tick scales with it, as WordPress admin's small-screen rule does.
		$this->assertSame(
			[
				'width'  => '1.875rem',
				'height' => '1.875rem',
				'margin' => '-0.1875rem -0.3125rem',
			],
			$styles['.sd-logo-checkbox input[type="checkbox"]:checked::before'] ?? null
		);

		// The white square around it is bigger still, and clicking it toggles the checkbox.
		$square = $styles['.sd-logo-checkbox'];
		$this->assertGreaterThan( $this->px( $box['width'] ), $this->px( $square['width'] ?? '0' ) );
		$this->assertGreaterThan( $this->px( $box['height'] ), $this->px( $square['height'] ?? '0' ) );
	}

	public function test_the_script_looks_up_only_elements_the_screen_prints(): void {
		$this->pending_logo( 'Corner Bakery' );
		$page   = $this->page();
		$script = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/admin-logo-moderation.js' );

		preg_match_all( "/'#([A-Za-z][\\w-]*)/", $script, $ids );
		$this->assertNotEmpty( $ids[1] );
		$missing = array_values(
			array_filter(
				array_unique( $ids[1] ),
				static fn ( string $id ): bool => ! str_contains( $page, 'id="' . $id . '"' )
			)
		);
		$this->assertSame( [], $missing, 'The script has no handlers for elements that are never on the page.' );
	}

	/**
	 * The screen's inline style rules, by selector.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function rules(): array {
		$method = new ReflectionMethod( Logo_Moderation::class, 'get_inline_styles' );
		$method->setAccessible( true );
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) $method->invoke( null ) );

		preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $css, $blocks, PREG_SET_ORDER );
		$rules = [];
		foreach ( $blocks as [ , $selectors, $body ] ) {
			$declarations = [];
			foreach ( array_filter( array_map( 'trim', explode( ';', $body ) ) ) as $declaration ) {
				[ $property, $value ]                   = array_map( 'trim', explode( ':', $declaration, 2 ) );
				$declarations[ strtolower( $property ) ] = $value;
			}
			foreach ( array_map( 'trim', explode( ',', $selectors ) ) as $selector ) {
				$rules[ $selector ] = array_merge( $rules[ $selector ] ?? [], $declarations );
			}
		}
		return $rules;
	}

	/**
	 * A CSS length in px, at WordPress admin's 16px root size.
	 */
	private function px( string $length ): float {
		$this->assertSame( 1, preg_match( '/^(-?[\d.]+)(px|rem)$/', trim( $length ), $m ), "{$length} is in px or rem." );
		return (float) $m[1] * ( 'rem' === $m[2] ? 16 : 1 );
	}
}
