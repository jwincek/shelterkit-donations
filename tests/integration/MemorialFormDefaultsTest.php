<?php
/**
 * The Memorial Form's script gets the block's Default Values (#181).
 *
 * The form starts on its Default Dedication Type and Default Honoree Type,
 * which the template prints. After a gift goes into the cart, and on Reset,
 * the script clears the form back to where it started, so it needs the two
 * values too: without them it went back to In Memory Of and Person. The
 * script's side is in tests/js/form-state.test.mjs.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

final class MemorialFormDefaultsTest extends WP_UnitTestCase {

	/**
	 * The form's context, and the values of its checked radios by name.
	 *
	 * @return array{0: array, 1: array<string, string>}
	 */
	private function render( array $attributes ): array {
		$json    = $attributes ? ' ' . wp_json_encode( $attributes ) : '';
		$tags    = new WP_HTML_Tag_Processor( do_blocks( "<!-- wp:shelter-donations/memorial-form{$json} /-->" ) );
		$context = null;
		$checked = [];
		while ( $tags->next_tag() ) {
			if ( null === $context && $tags->has_class( 'sd-memorial-form' ) ) {
				$context = json_decode( (string) $tags->get_attribute( 'data-wp-context' ), true );
			}
			if ( 'INPUT' === $tags->get_tag() && 'radio' === $tags->get_attribute( 'type' ) && null !== $tags->get_attribute( 'checked' ) ) {
				$checked[ (string) $tags->get_attribute( 'name' ) ] = (string) $tags->get_attribute( 'value' );
			}
		}
		$this->assertIsArray( $context, 'The form has a context.' );
		return [ $context, $checked ];
	}

	public function test_the_script_gets_the_choices_the_form_starts_on(): void {
		foreach ( [
			'the built-in defaults'   => [ [], 'memory', 'person' ],
			'In Honor Of a pet'       => [ [ 'defaultDedicationType' => 'honor', 'defaultHonoreeType' => 'pet' ], 'honor', 'pet' ],
			'In Memory Of a pet'      => [ [ 'defaultHonoreeType' => 'pet' ], 'memory', 'pet' ],
			'In Honor Of a person'    => [ [ 'defaultDedicationType' => 'honor' ], 'honor', 'person' ],
		] as $name => [ $attributes, $dedication, $honoree ] ) {
			[ $context, $checked ] = $this->render( $attributes );

			$this->assertSame( $dedication, $context['defaultDedicationType'] ?? null, "{$name}: dedication" );
			$this->assertSame( $honoree, $context['defaultHonoreeType'] ?? null, "{$name}: honoree" );
			$this->assertContains( $dedication, $checked, "{$name}: the radio the form starts on is the one it goes back to" );
			$this->assertContains( $honoree, $checked, "{$name}: the radio the form starts on is the one it goes back to" );
		}
	}

	public function test_a_value_wordpress_rejects_falls_back_as_the_form_does(): void {
		[ $context, $checked ] = $this->render( [ 'defaultDedicationType' => 'celebration', 'defaultHonoreeType' => 'cat' ] );

		$this->assertSame( 'memory', $context['defaultDedicationType'] );
		$this->assertSame( 'person', $context['defaultHonoreeType'] );
		$this->assertContains( 'memory', $checked );
		$this->assertContains( 'person', $checked );
	}
}
