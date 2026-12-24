<?php
/**
 * Interactive blocks arrive showing what their scripts would show (#172).
 *
 * WordPress processes an interactive block's directives on the server before
 * it sends the page. A directive bound to a value only the block's script
 * defines can't be worked out there, so WordPress removes what render.php
 * printed. Business Slideshow arrived with no dot marked, a play button with
 * no label or icon, and every slide reachable by Tab, until its script ran.
 * The server now works out the same values from the same context.
 *
 * Only blocks whose supports.interactivity is true, or has "interactive",
 * get this server pass. The last test fails when one of them has a binding
 * the server can't work out, when the pass changes anything render.php
 * printed, and when a block starts getting the pass without a case here.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_Block_Type_Registry;
use WP_Interactivity_API;
use WP_UnitTestCase;

use function Starter_Shelter\Abilities\Memberships\create;

final class ServerRenderedStateTest extends WP_UnitTestCase {

	/** The request's address, as the test began. */
	private ?string $request_uri = null;

	public function set_up(): void {
		parent::set_up();
		if ( ! function_exists( 'Starter_Shelter\Abilities\Memberships\create' ) ) {
			require_once dirname( __DIR__, 2 ) . '/includes/abilities/memberships.php';
		}
		if ( ! function_exists( 'Starter_Shelter\Abilities\Memorials\create' ) ) {
			require_once dirname( __DIR__, 2 ) . '/includes/abilities/memorials.php';
		}
		$this->request_uri = $_SERVER['REQUEST_URI'] ?? null;
		// State is page-wide and merges: start each test from a fresh page.
		$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
	}

	public function tear_down(): void {
		remove_filter( 'interactivity_process_directives', '__return_false' );
		$_GET = [];
		if ( null === $this->request_uri ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $this->request_uri;
		}
		parent::tear_down();
	}

	/**
	 * An active business member with an approved logo, as the slideshow lists.
	 */
	private function business( string $name ): void {
		$logo = self::factory()->attachment->create( [ 'post_mime_type' => 'image/jpeg' ] );
		update_attached_file( $logo, '2026/01/logo.jpg' );
		wp_update_attachment_metadata(
			$logo,
			[
				'file'  => '2026/01/logo.jpg',
				'sizes' => [
					'medium' => [
						'file'      => 'logo-300x300.jpg',
						'width'     => 300,
						'height'    => 300,
						'mime-type' => 'image/jpeg',
					],
				],
			]
		);

		$res = create(
			[
				'donor_email'        => strtolower( str_replace( ' ', '', $name ) ) . '@example.test',
				'donor_name'         => 'Owner',
				'membership_type'    => 'business',
				'tier'               => 'donor',
				'amount'             => 250,
				'date'               => gmdate( 'Y-m-d' ),
				'business_name'      => $name,
				'logo_attachment_id' => $logo,
			]
		);
		update_post_meta( $res['membership_id'], '_skdon_logo_status', 'approved' );
		update_post_meta( $res['membership_id'], '_skdon_logo_attachment_id', $logo );
	}

	private function campaign(): int {
		$term = wp_insert_term( 'Winter Warmth', 'skdon_campaign' );
		$id   = (int) $term['term_id'];
		update_term_meta( $id, '_skdon_campaign_type', 'donation_drive' );
		update_term_meta( $id, '_skdon_goal', 1000 );
		$gift = self::factory()->post->create( [ 'post_type' => 'skdon_donation', 'post_status' => 'publish' ] );
		update_post_meta( $gift, '_skdon_amount', 300 );
		wp_set_object_terms( $gift, [ $id ], 'skdon_campaign' );
		return $id;
	}

	/**
	 * Five memorials for the wall, newest first: three pets, two people,
	 * two of them in honor.
	 */
	private function memorials(): void {
		$memorials = [
			[ 'Biscuit', 'pet', 'memory', '2025-03-01' ],
			[ 'Grandma Rose', 'person', 'memory', '2025-06-10' ],
			[ 'Max & Bella', 'pet', 'honor', '2026-01-15' ],
			[ 'Uncle Ray', 'person', 'honor', '2026-02-20' ],
			[ 'Rosie & Max', 'pet', 'memory', '2026-03-05' ],
		];
		foreach ( $memorials as [ $name, $type, $dedication, $date ] ) {
			$created = \Starter_Shelter\Abilities\Memorials\create(
				[
					'honoree_name'    => $name,
					'memorial_type'   => $type,
					'dedication_type' => $dedication,
					'donation_date'   => $date . ' 10:00:00',
					'tribute_message' => 'Always remembered.',
					'amount'          => 25,
					'donor_name'      => 'Sam Lee',
					'donor_email'     => 'sam@example.org',
				]
			);
			$this->assertIsArray( $created, "Memorial for $name" );
		}
	}

	/**
	 * Opening tags of the elements carrying this class, in order.
	 *
	 * @return list<string>
	 */
	private static function tags( string $html, string $class ): array {
		preg_match_all( '/<[a-z]+\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*\bclass="(?:[^"]*\s)?' . preg_quote( $class, '/' ) . '(?:\s[^"]*)?"(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/', $html, $m );
		return $m[0];
	}

	private static function has_class( string $tag, string $class ): bool {
		return 1 === preg_match( '/\sclass="(?:[^"]*\s)?' . preg_quote( $class, '/' ) . '(?:\s[^"]*)?"/', $tag );
	}

	private static function is_inert( string $tag ): bool {
		return 1 === preg_match( '/\sinert(?=[\s>=\/])/', $tag );
	}

	/**
	 * The play button's opening tag and its icon's text.
	 *
	 * @return array{string, string}
	 */
	private static function play_button( string $html ): array {
		preg_match( '/(<button\b[^>]*\bclass="sd-bs-play"[^>]*>)\s*<span\b[^>]*>([^<]*)<\/span>/', $html, $m );
		return [ $m[1] ?? '', $m[2] ?? '' ];
	}

	/**
	 * Asserts the slideshow shows its first slide, as the script starts it.
	 */
	private function assert_on_first_slide( string $html ): void {
		$dots = self::tags( $html, 'sd-bs-dot' );
		$this->assertCount( 2, $dots );
		$this->assertTrue( self::has_class( $dots[0], 'is-active' ), 'the first dot is marked' );
		$this->assertStringContainsString( 'aria-current="true"', $dots[0] );
		$this->assertFalse( self::has_class( $dots[1], 'is-active' ) );
		$this->assertStringNotContainsString( 'aria-current="true"', $dots[1] );

		$slides = self::tags( $html, 'sd-bs-slide' );
		$this->assertCount( 2, $slides );
		$this->assertFalse( self::is_inert( $slides[0] ), 'the slide on show can be reached' );
		$this->assertTrue( self::is_inert( $slides[1] ), 'the slide off screen is out of the tab order' );
	}

	public function test_the_slideshow_arrives_on_its_first_slide_playing(): void {
		$this->business( 'Acme Feed' );
		$this->business( 'Bark Bakery' );

		$html = do_blocks( '<!-- wp:shelter-donations/business-slideshow /-->' );

		$this->assert_on_first_slide( $html );
		$this->assertMatchesRegularExpression( '/\sstyle="[^"]*transform:\s*translateX\(-0%\)/', self::tags( $html, 'sd-bs-track' )[0] ?? '', 'the track on its first slide' );

		preg_match( "/class=\"sd-business-slideshow[^>]*\sdata-wp-context='([^']*)'/", $html, $m );
		$context = json_decode( html_entity_decode( $m[1] ?? '', ENT_QUOTES ), true );
		$this->assertTrue( $context['isPlaying'] ?? null, 'the visitor\'s choice: playing' );
		$this->assertFalse( $context['hovered'] ?? null, 'the pointer holds the slides through its own key (#176)' );

		[ $button, $icon ] = self::play_button( $html );
		$this->assertStringContainsString( 'aria-label="Pause"', $button );
		$this->assertStringNotContainsString( 'aria-pressed', $button, 'the label alone says what the button does, as the ARIA carousel pattern has it (#176)' );
		$this->assertSame( '❚❚', $icon, 'the icon view.js shows while playing' );
	}

	public function test_a_slideshow_without_autoplay_arrives_paused(): void {
		$this->business( 'Acme Feed' );
		$this->business( 'Bark Bakery' );

		$html = do_blocks( '<!-- wp:shelter-donations/business-slideshow {"autoplay":false} /-->' );

		$this->assert_on_first_slide( $html );
		[ $button, $icon ] = self::play_button( $html );
		$this->assertStringContainsString( 'aria-label="Play"', $button, 'it was labelled "Pause" whatever the setting' );
		$this->assertStringNotContainsString( 'aria-pressed', $button );
		$this->assertSame( '▶', $icon );
	}

	public function test_the_template_shows_the_same_without_the_server_pass(): void {
		$this->business( 'Acme Feed' );
		$this->business( 'Bark Bakery' );
		add_filter( 'interactivity_process_directives', '__return_false' );

		foreach ( [ true, false ] as $autoplay ) {
			$html = do_blocks( '<!-- wp:shelter-donations/business-slideshow {"autoplay":' . wp_json_encode( $autoplay ) . '} /-->' );

			$this->assert_on_first_slide( $html );
			[ $button, $icon ] = self::play_button( $html );
			$this->assertStringContainsString( $autoplay ? 'aria-label="Pause"' : 'aria-label="Play"', $button );
			$this->assertStringNotContainsString( 'aria-pressed', $button );
			$this->assertSame( $autoplay ? '❚❚' : '▶', $icon );
		}
	}

	public function test_two_slideshows_each_start_on_their_own_first_slide(): void {
		$this->business( 'Acme Feed' );
		$this->business( 'Bark Bakery' );

		$html = do_blocks( str_repeat( '<!-- wp:shelter-donations/business-slideshow /-->', 2 ) );

		[ $first, $second ] = array_values( array_filter( preg_split( '/(?=<div\b[^>]*\bclass="sd-business-slideshow\b)/', $html ), static fn ( $part ) => str_contains( $part, 'sd-bs-dot' ) ) );
		$this->assert_on_first_slide( $first );
		$this->assert_on_first_slide( $second );
	}

	/**
	 * Every binding outside a <template>, and outside the list items a block
	 * prints itself and marks data-wp-each-child, which WordPress leaves
	 * alone too, with its namespace and the context WordPress evaluates it in.
	 *
	 * @return list<array{string, string, string, array<string, mixed>}>
	 */
	private static function bindings( string $html ): array {
		$void  = [ 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' ];
		$stack = [];
		$out   = [];
		preg_match_all( '#<(/?)([a-zA-Z][a-zA-Z0-9-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#', $html, $tags, PREG_SET_ORDER );
		foreach ( $tags as $tag ) {
			$name = strtolower( $tag[2] );
			if ( '/' === $tag[1] ) {
				while ( $stack && array_pop( $stack )[0] !== $name ) {
					continue;
				}
				continue;
			}

			$parent  = $stack ? end( $stack ) : [ '', '', [], false ];
			$ns      = $parent[1];
			$context = $parent[2];

			preg_match_all( '/\s([a-z][a-z0-9_:.-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/i', $tag[3], $attrs, PREG_SET_ORDER );
			$values = [];
			foreach ( $attrs as $attr ) {
				$values[ strtolower( $attr[1] ) ] = html_entity_decode( ( $attr[2] ?? '' ) . ( $attr[3] ?? '' ) . ( $attr[4] ?? '' ), ENT_QUOTES );
			}
			$template = $parent[3] || 'template' === $name || isset( $values['data-wp-each-child'] );

			if ( isset( $values['data-wp-interactive'] ) ) {
				$json = json_decode( $values['data-wp-interactive'], true );
				$ns   = is_array( $json ) ? (string) ( $json['namespace'] ?? '' ) : $values['data-wp-interactive'];
			}
			foreach ( $values as $attr => $value ) {
				if ( ! preg_match( '/^data-wp-context(?:---[a-z0-9_-]+)?$/', $attr ) ) {
					continue;
				}
				$for = $ns;
				if ( preg_match( '#^([a-z0-9/_-]+)::(.*)$#s', $value, $m ) ) {
					[ , $for, $value ] = $m;
				}
				$json = json_decode( $value, true );
				if ( is_array( $json ) ) {
					$context[ $for ] = array_replace_recursive( $context[ $for ] ?? [], $json );
				}
			}

			if ( ! $template ) {
				foreach ( $values as $attr => $value ) {
					if ( preg_match( '/^data-wp-(?:bind|text|class|style)(?:--[a-z0-9_-]+)?$/', $attr ) ) {
						$out[] = [ $ns, $attr, $value, $context ];
					}
				}
			}

			if ( ! in_array( $name, $void, true ) && ! str_ends_with( rtrim( $tag[3] ), '/' ) ) {
				$stack[] = [ $name, $ns, $context, $template ];
			}
		}
		return $out;
	}

	/**
	 * Whether WordPress can work the value out on the server, as
	 * WP_Interactivity_API::evaluate() does: from state or context only.
	 *
	 * @param array<string, mixed> $context Context by namespace.
	 */
	private static function resolves( string $ns, string $expression, array $context ): bool {
		$expression = ltrim( $expression, '!' );
		if ( str_contains( $expression, '::' ) ) {
			[ $ns, $expression ] = explode( '::', $expression, 2 );
		}
		$path    = explode( '.', $expression );
		$root    = array_shift( $path );
		$current = match ( $root ) {
			'state'   => wp_interactivity_state( $ns ),
			'context' => $context[ $ns ] ?? [],
			default   => null,
		};
		if ( null === $current ) {
			return false;
		}
		// A form's `state.form` is its entry under `state.forms`, by the
		// element's formId (Form_State::form()), so look in there.
		if ( 'state' === $root && 'form' === ( $path[0] ?? '' ) && isset( $current['forms'] ) ) {
			array_shift( $path );
			$current = $current['forms'][ (string) ( $context[ $ns ]['formId'] ?? '' ) ] ?? null;
			if ( ! is_array( $current ) ) {
				return false;
			}
		}
		foreach ( $path as $segment ) {
			if ( $current instanceof \Closure ) {
				return true;
			}
			if ( is_array( $current ) && array_key_exists( $segment, $current ) ) {
				$current = $current[ $segment ];
				continue;
			}
			return 'length' === $segment && ( is_array( $current ) || is_string( $current ) );
		}
		return true;
	}

	/**
	 * Each element with its attributes, and the text of each element whose
	 * text a directive sets: what a visitor gets, with the incidental
	 * differences of how WordPress writes an attribute evened out.
	 *
	 * @return list<string>
	 */
	private static function rendered( string $html ): array {
		$booleans = [ 'checked', 'disabled', 'hidden', 'inert', 'readonly', 'required', 'selected' ];
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$out = [];
		foreach ( ( new \DOMXPath( $document ) )->query( '//*' ) as $element ) {
			$attributes = [];
			foreach ( $element->attributes as $attribute ) {
				$value = $attribute->value;
				if ( 'class' === $attribute->name ) {
					$value = preg_split( '/\s+/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY );
					sort( $value );
					$value = implode( ' ', $value );
				} elseif ( 'style' === $attribute->name ) {
					$value = array_filter( array_map( static fn ( $rule ) => preg_replace( '/\s*:\s*/', ':', trim( $rule ) ), explode( ';', $value ) ) );
					sort( $value );
					$value = implode( ';', $value );
				} elseif ( in_array( $attribute->name, $booleans, true ) ) {
					$value = '';
				}
				$attributes[ $attribute->name ] = $value;
			}
			ksort( $attributes );
			$entry = $element->nodeName . ' ' . wp_json_encode( $attributes );
			if ( $element->hasAttribute( 'data-wp-text' ) ) {
				$entry .= ' text: ' . trim( (string) preg_replace( '/\s+/', ' ', $element->textContent ) );
			}
			$out[] = $entry;
		}
		return $out;
	}

	/**
	 * Contribution Tabs' default tab is a whole number, as the tabs' indexes
	 * are. WordPress rewrites a post's blocks before showing them, which
	 * turns a saved 1.0 into 1, but markup rendered without that step, as
	 * do_blocks() on its own does, kept 1.0: PHP chose no tab, and the
	 * script, which gets 1, chose the second once it ran.
	 */
	public function test_a_default_tab_saved_as_a_decimal_still_chooses_its_tab(): void {
		$html  = do_blocks( '<!-- wp:shelter-donations/contribution-tabs {"defaultTab":1.0} /-->' );
		$state = wp_interactivity_state( 'shelter-donations/contribution-tabs' );

		$this->assertSame( [ 1 ], array_values( array_column( $state['tabs'] ?? [], 'activeTab' ) ) );
		$this->assertMatchesRegularExpression( '/class="sd-tab-button sd-tab-active"\s+id="sd-tabs-\d+-tab-1"\s+aria-selected="true"/', $html );
	}

	public function test_every_binding_in_a_block_wordpress_processes_resolves_on_the_server(): void {
		$this->business( 'Acme Feed' );
		$this->business( 'Bark Bakery' );
		$campaign = $this->campaign();
		$this->memorials();
		// A form's id, when it has none, comes from wp_unique_id(), which
		// differs between the two renders compared below. A case's '?' is
		// the page's query string, and its 'inner blocks' the markup inside.
		$forms            = '<!-- wp:shelter-donations/donation-form {"formId":"sd-tabs-donation"} /-->'
			. '<!-- wp:shelter-donations/membership-form {"formId":"sd-tabs-membership","membershipType":"business","defaultTier":"donor"} /-->'
			. '<!-- wp:shelter-donations/memorial-form {"formId":"sd-tabs-memorial","defaultDedicationType":"honor"} /-->';
		$cases            = [
			'shelter-donations/business-slideshow' => [ [] ],
			'shelter-donations/campaign-card'      => [ [ 'campaignId' => $campaign ] ],
			'shelter-donations/campaign-progress'  => [ [ 'campaignId' => $campaign ] ],
			'shelter-donations/contribution-tabs'  => [
				[ 'inner blocks' => $forms ],
				[
					'defaultTab'   => 1,
					'tabLabels'    => [ 'Give', 'Join', 'Remember' ],
					'tabIcons'     => [ 'heart', '', 'format-quote' ],
					'inner blocks' => $forms,
				],
				[
					'defaultTab'   => 2,
					'inner blocks' => $forms,
				],
				[ 'defaultTab' => 1 ],
			],
			'shelter-donations/donation-form'      => [
				[ 'formId' => 'sd-donation-a' ],
				[
					'formId'        => 'sd-donation-b',
					'defaultAmount' => 75,
					'minAmount'     => 100,
					'campaignId'    => $campaign,
				],
			],
			'shelter-donations/donor-dashboard'    => [ [] ],
			'shelter-donations/donor-stats'        => [ [] ],
			'shelter-donations/membership-form'    => [
				[ 'formId' => 'sd-membership-a' ],
				[
					'formId'         => 'sd-membership-b',
					'membershipType' => 'business',
					'layout'         => 'cards',
					'showBenefits'   => true,
					'defaultTier'    => 'donor',
					'showAnonymous'  => true,
				],
				[
					'formId'      => 'sd-membership-c',
					'defaultTier' => 'family',
					'campaignId'  => $campaign,
				],
			],
			'shelter-donations/memorial-form'      => [
				[ 'formId' => 'sd-memorial-a' ],
				[
					'formId'                => 'sd-memorial-b',
					'defaultDedicationType' => 'honor',
					'defaultHonoreeType'    => 'pet',
					'presetAmounts'         => [ 50, 100, 200 ],
					'defaultAmount'         => 100,
				],
				[
					'formId'                 => 'sd-memorial-c',
					'defaultAmount'          => 5,
					'minAmount'              => 10,
					'showAnonymous'          => false,
					'showFamilyNotification' => false,
				],
			],
			'shelter-donations/memorial-wall'      => [
				[ 'archiveId' => 'sd-wall-a' ],
				[
					'archiveId' => 'sd-wall-b',
					'perPage'   => 2,
					'?'         => [ 'memorial-page' => '2' ],
				],
				[
					'archiveId'       => 'sd-wall-c',
					'perPage'         => 2,
					'paginationStyle' => 'load-more',
				],
				[
					'archiveId' => 'sd-wall-d',
					'perPage'   => 1,
					'?'         => [
						'ref'                 => 'newsletter',
						'memorial-type'       => 'pet',
						'memorial-dedication' => 'all',
						'memorial-search'     => 'Max',
					],
				],
				[
					'archiveId'       => 'sd-wall-e',
					'perPage'         => 1,
					'paginationStyle' => 'load-more',
					'?'               => [
						'memorial-dedication' => 'honor',
						'memorial-page'       => '2',
					],
				],
				[
					'archiveId' => 'sd-wall-f',
					'?'         => [ 'memorial-search' => 'Nobody' ],
				],
			],
		];
		$without_bindings = [ 'shelter-donations/donor-dashboard' ];

		$processed = [];
		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $type ) {
			$support = $type->supports['interactivity'] ?? false;
			if ( str_starts_with( $type->name, 'shelter-donations/' ) && ( true === $support || ! empty( $support['interactive'] ) ) ) {
				$processed[] = $type->name;
			}
		}
		sort( $processed );
		$this->assertSame( $processed, array_keys( $cases ), 'Each block WordPress processes on the server needs a case here; once its bindings all resolve, it can join.' );

		foreach ( $cases as $block => $variants ) {
			foreach ( $variants as $attributes ) {
				$query = $attributes['?'] ?? [];
				$inner = $attributes['inner blocks'] ?? '';
				unset( $attributes['?'], $attributes['inner blocks'] );
				// As a request sets them: WordPress slashes $_GET as it loads.
				$_GET                   = wp_slash( $query );
				$_SERVER['REQUEST_URI'] = '/memorials/' . ( $query ? '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) : '' );

				$opener = '<!-- wp:' . $block . ' ' . wp_json_encode( (object) $attributes );
				$markup = '' === $inner ? $opener . ' /-->' : $opener . ' -->' . $inner . '<!-- /wp:' . $block . ' -->';
				$label  = $block . ' ' . wp_json_encode( $attributes ) . ( '' === $inner ? '' : ' with inner blocks' ) . ( $query ? ' ?' . http_build_query( $query ) : '' );

				$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
				add_filter( 'interactivity_process_directives', '__return_false' );
				$printed = do_blocks( $markup );
				remove_filter( 'interactivity_process_directives', '__return_false' );

				$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
				$html                        = do_blocks( $markup );
				$found                       = self::bindings( $html );
				if ( in_array( $block, $without_bindings, true ) ) {
					$this->assertNotSame( '', trim( $html ), "$label rendered" );
				} else {
					$this->assertNotEmpty( $found, "$label rendered with its bindings" );
				}

				$unresolved = [];
				foreach ( $found as [ $ns, $attr, $expression, $context ] ) {
					if ( ! self::resolves( $ns, $expression, $context ) ) {
						$unresolved[] = "$attr=\"$expression\"";
					}
				}
				$this->assertSame( [], array_values( array_unique( $unresolved ) ), "$label: WordPress removes what render.php printed for these, until the script runs" );
				// wp_unique_id() numbers ids afresh on each render.
				$prefixes = [];
				preg_match_all( '/\sid=["\']([a-z][a-z0-9_-]*-)\d+["\']/', $printed . $html, $ids );
				foreach ( array_unique( $ids[1] ) as $prefix ) {
					$prefixes[] = '/\b' . preg_quote( $prefix, '/' ) . '\d+\b/';
				}
				$even = static fn ( string $markup ): string => $prefixes ? (string) preg_replace( $prefixes, 'ID', $markup ) : $markup;
				$this->assertSame( self::rendered( $even( $printed ) ), self::rendered( $even( $html ) ), "$label: WordPress's server pass changed what render.php printed, so the page shows one thing without JavaScript and another before the script runs" );
			}
		}
	}
}
