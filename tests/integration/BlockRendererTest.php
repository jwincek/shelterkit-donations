<?php
/**
 * Every block previews in the editor with its number attributes set (#114).
 *
 * The editor previews a block through /wp/v2/block-renderer, which sanitizes
 * the attributes against the block's schema, and that makes a `number` a
 * float: the render receives 17.0 where the published page, reading the
 * block's comment, receives 17. The render files declare strict_types, so a
 * float passed on to an int parameter throws, and the preview fails while the
 * page works. Campaign Card's did, once a donation drive was chosen.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_REST_Request;
use WP_UnitTestCase;

final class BlockRendererTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function test_the_block_renderer_makes_a_number_a_float(): void {
		// The premise: if core ever stops doing this, the test below proves less.
		$this->assertIsFloat( rest_sanitize_value_from_schema( '17', [ 'type' => 'number' ] ) );
	}

	/**
	 * @dataProvider blocks_with_numbers
	 *
	 * @param array<string, int|float> $numbers Each number attribute => its default.
	 */
	public function test_the_editor_preview_renders_with_number_attributes( string $name, array $numbers ): void {
		foreach ( [ 'donation_drive', 'membership_drive' ] as $type ) {
			$campaign = self::factory()->term->create( [ 'taxonomy' => 'skdon_campaign', 'name' => "Preview {$type}" ] );
			update_term_meta( $campaign, '_skdon_campaign_type', $type );
			update_term_meta( $campaign, '_skdon_goal', 1000 );
			update_term_meta( $campaign, '_skdon_end_date', wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ) );

			$attributes = [];
			foreach ( $numbers as $attribute => $default ) {
				$attributes[ $attribute ] = 'campaignId' === $attribute ? $campaign : ( $default ?: 1 );
			}

			$request = new WP_REST_Request( 'GET', "/wp/v2/block-renderer/{$name}" );
			$request->set_query_params( [ 'context' => 'edit', 'attributes' => $attributes ] );
			$response = rest_do_request( $request );

			$this->assertSame( 200, $response->get_status(), "{$name} with a {$type}: " . wp_json_encode( $response->get_data() ) );
			$this->assertIsString( $response->get_data()['rendered'] ?? null );
		}
	}

	/**
	 * @return array<string, array{0: string, 1: array<string, int|float>}>
	 */
	public function blocks_with_numbers(): array {
		$out = [];
		foreach ( glob( dirname( __DIR__, 2 ) . '/blocks/*/block.json' ) ?: [] as $file ) {
			$meta    = json_decode( (string) file_get_contents( $file ), true );
			$numbers = [];
			foreach ( $meta['attributes'] ?? [] as $attribute => $schema ) {
				if ( 'number' === ( $schema['type'] ?? '' ) ) {
					$numbers[ $attribute ] = $schema['default'] ?? 0;
				}
			}
			if ( $numbers ) {
				$out[ $meta['name'] ] = [ $meta['name'], $numbers ];
			}
		}
		return $out;
	}
}
