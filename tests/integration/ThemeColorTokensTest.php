<?php
/**
 * The blocks' greys come from the plugin's own tokens, not from theme presets.
 *
 * Issue #139. A grey preset name means something different in each theme.
 * `contrast-3` is Twenty Twenty-Four's lightest grey, so helper text in it
 * read at 2.37:1, and it is undefined in Twenty Twenty-Five and Ipsum, where
 * the fallbacks written beside it applied instead: #999 at 2.85:1. On a dark
 * style, light fallback panels such as #f8f9fa carried the theme's light
 * text at 1.5:1, and two blocks switched to dark cards by the visitor's
 * system setting rather than the theme's.
 *
 * blocks/shared/tokens.css derives the same roles from the text color each
 * element already has, so they follow any theme, dark style or section. The
 * colors themselves were measured in a browser on six themes. This test
 * guards the structure around them:
 *
 * - every block stylesheet loads tokens.css, on the page and in the editor;
 * - the tokens stay derived from currentcolor and unregistered;
 * - no theme-specific grey preset or system dark mode comes back;
 * - a grey is only ever written beside the background it was chosen for.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use WP_Block_Type_Registry;
use WP_UnitTestCase;

final class ThemeColorTokensTest extends WP_UnitTestCase {

	/**
	 * Color presets a block stylesheet may still name.
	 *
	 * Only base and contrast exist in every block theme. The vivid colors are
	 * in core's default palette, which every site defines, so they are fixed
	 * status colors in practice. The accent comes from Shelter Details'
	 * --shelterkit-accent, not a theme color.
	 */
	private const ALLOWED_COLOR_PRESETS = [
		'base',
		'contrast',
		'vivid-red',
	];

	/** The roles tokens.css defines. */
	private const TOKENS = [
		'sd-text-muted',
		'sd-border',
		'sd-border-strong',
		'sd-surface',
		'sd-surface-strong',
	];

	/**
	 * The plugin's registered block types, by name.
	 *
	 * @return array<string, \WP_Block_Type>
	 */
	private function blocks(): array {
		return array_filter(
			WP_Block_Type_Registry::get_instance()->get_all_registered(),
			static fn( string $name ): bool => str_starts_with( $name, 'shelter-donations/' ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Every stylesheet the blocks load, by path inside the plugin, without
	 * comments: a comment may name a preset to explain why it is gone.
	 *
	 * @return array<string, string>
	 */
	private function sheets(): array {
		$sheets = [];
		foreach ( array_merge( glob( STARTER_SHELTER_PATH . 'blocks/*/style.css' ), glob( STARTER_SHELTER_PATH . 'blocks/shared/*.css' ) ) as $path ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a stylesheet inside this plugin.
			$css = (string) file_get_contents( $path );

			$sheets[ substr( $path, strlen( STARTER_SHELTER_PATH ) ) ] = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		}
		$this->assertGreaterThan( 12, count( $sheets ) );
		return $sheets;
	}

	/**
	 * Each rule of a stylesheet: its selector and its declarations.
	 *
	 * @return array<int, array{0: string, 1: string}>
	 */
	private function rules( string $css ): array {
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER );
		return array_map( static fn( array $rule ): array => [ trim( preg_replace( '/\s+/', ' ', $rule[1] ) ), $rule[2] ], $m );
	}

	public function test_the_tokens_stylesheet_is_registered(): void {
		$style = wp_styles()->query( 'sd-tokens' );

		$this->assertNotFalse( $style, 'sd-tokens must be registered with the blocks' );
		$this->assertSame( STARTER_SHELTER_URL . 'blocks/shared/tokens.css', $style->src );
		$this->assertFileExists( STARTER_SHELTER_PATH . 'blocks/shared/tokens.css' );
	}

	/**
	 * A block's stylesheet is what WordPress loads for it on the page and in
	 * the editor canvas, so the dependency carries the tokens to both.
	 */
	public function test_every_block_stylesheet_loads_the_tokens(): void {
		$checked = 0;
		foreach ( $this->blocks() as $name => $block ) {
			foreach ( array_merge( $block->style_handles, $block->editor_style_handles ) as $handle ) {
				$style = wp_styles()->query( $handle );
				$this->assertNotFalse( $style, "{$name}: {$handle} is not registered" );
				$this->assertContains( 'sd-tokens', $style->deps, "{$name}: {$handle} must depend on the tokens" );
				++$checked;
			}
		}
		$this->assertGreaterThan( 10, $checked );
	}

	/** The amount picker and the form messages are loaded by the forms, and read the tokens too. */
	public function test_the_shared_stylesheets_load_the_tokens(): void {
		foreach ( [ 'sd-form-feedback', 'sd-amount-selector' ] as $handle ) {
			$style = wp_styles()->query( $handle );
			$this->assertNotFalse( $style, "{$handle} is not registered" );
			$this->assertContains( 'sd-tokens', $style->deps, "{$handle} must depend on the tokens" );
		}
	}

	/**
	 * Each token is a share of currentcolor, so it resolves against the text
	 * of the element that uses it. Registered with @property as a color, it
	 * would resolve once, on :root, to the page's text, and a token used
	 * inside a dark section or on a colored button would be wrong.
	 */
	public function test_the_tokens_follow_the_text_color_where_they_are_used(): void {
		$css = $this->sheets()['blocks/shared/tokens.css'];

		preg_match_all( '/--(sd-[a-z-]+)\s*:\s*([^;]+);/', $css, $m, PREG_SET_ORDER );
		$this->assertSame( self::TOKENS, array_column( $m, 1 ) );
		foreach ( $m as [ , $name, $value ] ) {
			$this->assertMatchesRegularExpression( '/^color-mix\(in srgb, currentcolor \d+%, transparent\)$/', trim( $value ), $name );
		}
		foreach ( $this->sheets() as $file => $sheet ) {
			$this->assertDoesNotMatchRegularExpression( '/@property\s+--sd-(?:text-muted|border|surface)/', $sheet, $file );
		}
	}

	/** Every token a stylesheet reads exists, and every one is used. */
	public function test_the_tokens_used_are_the_tokens_defined(): void {
		$used = [];
		foreach ( $this->sheets() as $file => $css ) {
			preg_match_all( '/var\(\s*--(sd-(?:text-muted|border(?:-strong)?|surface(?:-strong)?))\s*\)/', $css, $m );
			$used = array_merge( $used, $m[1] );
		}
		$used = array_values( array_unique( $used ) );
		sort( $used );
		$tokens = self::TOKENS;
		sort( $tokens );

		$this->assertSame( $tokens, $used );
	}

	public function test_no_theme_specific_color_preset_is_named(): void {
		foreach ( $this->sheets() as $file => $css ) {
			preg_match_all( '/--wp--preset--color--([a-z0-9-]+)/', $css, $m );
			$this->assertSame( [], array_values( array_diff( array_unique( $m[1] ), self::ALLOWED_COLOR_PRESETS ) ), "{$file} names a theme color that not every theme has, or has with another meaning" );
		}
	}

	/**
	 * Dark colors follow the theme's dark styles through currentcolor. A
	 * media query on the visitor's system setting put dark cards on light
	 * sites and light cards on dark styles.
	 */
	public function test_no_block_follows_the_visitors_system_dark_mode(): void {
		foreach ( $this->sheets() as $file => $css ) {
			$this->assertStringNotContainsString( 'prefers-color-scheme', $css, $file );
		}
	}

	/**
	 * A fixed grey is only right on the background it was chosen for. So a
	 * rule may set a grey text color only beside its own background, as the
	 * donor level badges do, and a grey background only beside its own text.
	 * Every other grey is a token.
	 */
	public function test_a_fixed_grey_comes_with_its_own_background(): void {
		$checked = 0;
		foreach ( $this->sheets() as $file => $css ) {
			foreach ( $this->rules( $css ) as [ $selector, $body ] ) {
				preg_match_all( '/(?:^|;)\s*([a-z-]+)\s*:\s*([^;]+)/', $body, $decls, PREG_SET_ORDER );
				$props = array_column( $decls, 1 );
				foreach ( $decls as [ , $prop, $value ] ) {
					// The fallback of the theme's own base or text color is not a fixed grey.
					$value = (string) preg_replace( '/var\(--wp--preset--color--(?:base|contrast),\s*#[0-9a-f]+\)/i', '', $value );
					if ( ! preg_match_all( '/#([0-9a-f]{3}|[0-9a-f]{6})\b/i', $value, $hex ) ) {
						continue;
					}
					foreach ( $hex[1] as $h ) {
						$h = strtolower( 3 === strlen( $h ) ? preg_replace( '/(.)/', '$1$1', $h ) : $h );
						if ( in_array( $h, [ 'ffffff', '000000' ], true ) || substr( $h, 0, 2 ) !== substr( $h, 2, 2 ) || substr( $h, 0, 2 ) !== substr( $h, 4, 2 ) ) {
							continue;
						}
						++$checked;
						if ( 'color' === $prop ) {
							$this->assertTrue( in_array( 'background', $props, true ) || in_array( 'background-color', $props, true ), "{$file}: {$selector} sets the grey text #{$h} without its background" );
						} elseif ( in_array( $prop, [ 'background', 'background-color' ], true ) ) {
							$this->assertContains( 'color', $props, "{$file}: {$selector} sets the grey background #{$h} without its text" );
						} else {
							$this->fail( "{$file}: {$selector} sets {$prop} to the fixed grey #{$h}; use a token" );
						}
					}
				}
			}
		}
		$this->assertGreaterThan( 0, $checked, 'The donor level badges keep their fixed pairs.' );
	}

	/**
	 * A field or button on the theme's base color takes base's text color.
	 * Its own text is otherwise the browser's black, which a dark style's
	 * base cannot carry.
	 */
	public function test_fields_on_the_base_color_take_its_text(): void {
		$checked = 0;
		foreach ( $this->sheets() as $file => $css ) {
			foreach ( $this->rules( $css ) as [ $selector, $body ] ) {
				if ( ! preg_match( '/background:\s*var\(--wp--preset--color--base/', $body ) || ! preg_match( '/\.sd-(?:amount-button|select|text-input|textarea|search-input|filter-select|bs-arrow)\b/', $selector ) ) {
					continue;
				}
				++$checked;
				$this->assertMatchesRegularExpression( '/(?:^|;)\s*color:\s*var\(--wp--preset--color--contrast/', $body, "{$file}: {$selector}" );
			}
		}
		$this->assertGreaterThanOrEqual( 6, $checked );
	}
}
