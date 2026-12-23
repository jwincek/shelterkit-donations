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
 * Issue #164 did the same for status text. A fixed red, amber or green read
 * at 3.4-3.9:1 on dark styles and Twenty Twenty-One, and the logo upload's
 * green at 2.8-3.8:1 on light themes. The status tokens mix each with the
 * element's text color; the text set beside its own background, such as
 * Campaign Card's "Ended" badge, must reach 4.5:1 on that background.
 *
 * Issue #165: the accent as text, mixed with the text color the same way,
 * in one token. The form blocks, which can set their own accent, define it
 * again from theirs.
 *
 * Issue #166 moved the My Account screens' inline styles into
 * assets/css/my-account.css, which reads the same tokens, so it is checked
 * with the block stylesheets.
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
	 * Only base and contrast exist in every block theme. Status colors come
	 * from the status tokens (#164), and the accent from Shelter Details'
	 * --shelterkit-accent, not from theme colors.
	 */
	private const ALLOWED_COLOR_PRESETS = [
		'base',
		'contrast',
	];

	/** The grey roles tokens.css defines: shares of the text color. */
	private const TOKENS = [
		'sd-text-muted',
		'sd-border',
		'sd-border-strong',
		'sd-surface',
		'sd-surface-strong',
	];

	/** The status roles tokens.css defines: each status color mixed with the text color. */
	private const STATUS_TOKENS = [
		'sd-text-error',
		'sd-text-lit',
		'sd-text-success',
		'sd-text-warning',
	];

	/** The block stylesheets that set their own --sd-accent and use the accent as text. */
	private const OWN_ACCENT_SHEETS = [
		'blocks/donation-form/style.css',
		'blocks/membership-form/style.css',
		'blocks/memorial-form/style.css',
	];

	/**
	 * The status text #164 measured, by stylesheet and rule: the property
	 * and the status token it must read.
	 */
	private const STATUS_RULES = [
		[ 'blocks/shared/form-feedback.css', '.sd-required', 'color', 'sd-text-error' ],
		[ 'blocks/shared/form-feedback.css', '.sd-field-error-message', 'color', 'sd-text-error' ],
		[ 'blocks/shared/form-feedback.css', '.sd-field-error .sd-text-input, .sd-field-error .sd-textarea, .sd-field-error .sd-custom-input, .sd-field-error .sd-select', 'border-color', 'sd-text-error' ],
		[ 'blocks/campaign-progress/style.css', '.sd-campaign-progress .sd-stat-ended .sd-stat-label', 'color', 'sd-text-error' ],
		[ 'blocks/memorial-wall/style.css', '.sd-candle-button.sd-candle-lit', 'color', 'sd-text-lit' ],
		[ 'blocks/memorial-wall/style.css', '.sd-candle-button:hover', 'color', 'sd-text-lit' ],
		[ 'blocks/membership-form/style.css', '.sd-logo-status', 'color', 'sd-text-success' ],
		[ 'assets/css/my-account.css', '.woocommerce-MyAccount-content .sd-cancel-btn', 'color', 'sd-text-error' ],
		[ 'assets/css/my-account.css', '.woocommerce-MyAccount-content .sd-expiry-warning', 'color', 'sd-text-warning' ],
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
		foreach ( array_merge( glob( STARTER_SHELTER_PATH . 'blocks/*/style.css' ), glob( STARTER_SHELTER_PATH . 'blocks/shared/*.css' ), [ STARTER_SHELTER_PATH . 'assets/css/my-account.css' ] ) as $path ) {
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
		$this->assertSame( array_merge( self::TOKENS, self::STATUS_TOKENS, [ 'sd-accent-text' ] ), array_column( $m, 1 ) );
		foreach ( $m as [ , $name, $value ] ) {
			if ( 'sd-accent-text' === $name ) {
				$pattern = '/^var\(--shelterkit-accent-text, color-mix\(in srgb, var\(--shelterkit-accent, #2271b1\) \d+%, currentcolor\)\)$/';
			} elseif ( in_array( $name, self::STATUS_TOKENS, true ) ) {
				$pattern = '/^color-mix\(in srgb, #[0-9a-f]{6} \d+%, currentcolor\)$/';
			} else {
				$pattern = '/^color-mix\(in srgb, currentcolor \d+%, transparent\)$/';
			}
			$this->assertMatchesRegularExpression( $pattern, trim( $value ), $name );
		}
		foreach ( $this->sheets() as $file => $sheet ) {
			$this->assertDoesNotMatchRegularExpression( '/@property\s+--sd-(?:text-|border|surface)/', $sheet, $file );
		}
	}

	/** Every token a stylesheet reads exists, and every one is used. */
	public function test_the_tokens_used_are_the_tokens_defined(): void {
		$used = [];
		foreach ( $this->sheets() as $file => $css ) {
			preg_match_all( '/var\(\s*--(sd-(?:text-(?:muted|error|lit|success|warning)|accent-text|border(?:-strong)?|surface(?:-strong)?))\s*\)/', $css, $m );
			$used = array_merge( $used, $m[1] );
		}
		$used = array_values( array_unique( $used ) );
		sort( $used );
		$tokens = array_merge( self::TOKENS, self::STATUS_TOKENS, [ 'sd-accent-text' ] );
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

	/**
	 * The status text #164 measured reads a status token, which follows the
	 * text color around it, instead of a fixed red, amber or green.
	 */
	public function test_status_text_follows_the_text_color(): void {
		$sheets = $this->sheets();
		foreach ( self::STATUS_RULES as [ $file, $selector, $prop, $token ] ) {
			$found = array_values( array_filter( $this->rules( $sheets[ $file ] ), static fn( array $rule ): bool => $rule[0] === $selector ) );
			$this->assertCount( 1, $found, "{$file}: one rule for {$selector}" );
			$this->assertMatchesRegularExpression( '/(?:^|;)\s*' . preg_quote( $prop, '/' ) . ':\s*var\(--' . $token . '\)\s*(?:;|$)/', $found[0][1], "{$file}: {$selector} {$prop}" );
		}
	}

	/**
	 * Text with its own fixed background, such as a badge, reads the same on
	 * every theme, so it must reach 4.5:1 on that background. Campaign Card's
	 * "Ended" badge read at 4.41:1 and the Bronze donor level at 3.14:1.
	 */
	public function test_fixed_text_on_its_own_background_reaches_4_5_to_1(): void {
		$checked = 0;
		foreach ( $this->sheets() as $file => $css ) {
			foreach ( $this->rules( $css ) as [ $selector, $body ] ) {
				if ( ! preg_match( '/(?:^|;)\s*color:\s*(#[0-9a-f]{3}|#[0-9a-f]{6})\s*(?:;|$)/i', $body, $text )
					|| ! preg_match( '/(?:^|;)\s*background(?:-color)?:\s*(#[0-9a-f]{3}|#[0-9a-f]{6})\s*(?:;|$)/i', $body, $ground ) ) {
					continue;
				}
				++$checked;
				$ratio = $this->contrast( $text[1], $ground[1] );
				$this->assertGreaterThanOrEqual( 4.5, round( $ratio, 2 ), sprintf( '%s: %s puts %s on %s at %.2f:1', $file, $selector, $text[1], $ground[1], $ratio ) );
			}
		}
		$this->assertGreaterThanOrEqual( 8, $checked, 'The donor level badges, the Ended badge and the message boxes are fixed pairs.' );
	}

	/**
	 * Text in the accent reads --sd-accent-text, which mixes the accent with
	 * the text around it (#165), never the accent itself: the accent is
	 * chosen to carry text, and as text it read at 3.6-3.9:1 on Twenty
	 * Twenty-One. Icons may keep the accent; they sit beside text.
	 */
	public function test_accent_text_reads_the_accent_text_token(): void {
		$checked = 0;
		foreach ( $this->sheets() as $file => $css ) {
			foreach ( $this->rules( $css ) as [ $selector, $body ] ) {
				if ( ! preg_match( '/(?:^|;)\s*color:\s*([^;]+)/', $body, $color ) ) {
					continue;
				}
				if ( str_contains( $color[1], 'var(--sd-accent-text)' ) ) {
					++$checked;
					continue;
				}
				if ( preg_match( '/\bsvg$/', $selector ) ) {
					continue;
				}
				$this->assertDoesNotMatchRegularExpression( '/^var\(--(?:sd-accent|shelterkit-accent)[,)]|^var\(--sd-(?:membership|memorial)-color\)/', trim( $color[1] ), "{$file}: {$selector} colors text with the accent; use var(--sd-accent-text)" );
			}
		}
		$this->assertGreaterThanOrEqual( 12, $checked );
	}

	/**
	 * The shared accent text is the one Shelter Details 1.7.0 works out for
	 * the page (shelterkit-profile#21), else a share of the accent.
	 *
	 * A block's own accent is set on its wrapper, and a custom property's
	 * var() resolves where the property is declared. So a block that can set
	 * --sd-accent declares --sd-accent-text again on its wrapper, from its own
	 * accent, at the same share, for when no text color was worked out for
	 * it. Only there: declared on every wrapper, it would hide the shared
	 * one.
	 */
	public function test_blocks_with_their_own_accent_mix_it_at_the_same_share(): void {
		$sheets = $this->sheets();
		$this->assertMatchesRegularExpression( '/--sd-accent-text:\s*var\(--shelterkit-accent-text, color-mix\(in srgb, var\(--shelterkit-accent, #2271b1\) (\d+)%, currentcolor\)\);/', $sheets['blocks/shared/tokens.css'], 'tokens.css' );
		preg_match( '/--sd-accent-text:\s*var\(--shelterkit-accent-text, color-mix\(in srgb, var\(--shelterkit-accent, #2271b1\) (\d+)%/', $sheets['blocks/shared/tokens.css'], $share );

		foreach ( self::OWN_ACCENT_SHEETS as $file ) {
			$this->assertMatchesRegularExpression(
				'/\.sd-[a-z-]+\[style\*="--sd-accent"\]\s*\{\s*--sd-accent-text:\s*color-mix\(in srgb, var\(--sd-accent\) ' . $share[1] . '%, currentcolor\);\s*\}/',
				$sheets[ $file ],
				"{$file} must mix its own accent at {$share[1]}%"
			);
			$this->assertSame( 1, substr_count( $sheets[ $file ], '--sd-accent-text:' ), "{$file} declares the accent text only for its own accent" );
		}
	}

	/** WCAG contrast ratio between two hex colors. */
	private function contrast( string $a, string $b ): float {
		$luminance = static function ( string $hex ): float {
			$hex = ltrim( $hex, '#' );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			$channels = array_map(
				static function ( string $pair ): float {
					$c = hexdec( $pair ) / 255;
					return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
				},
				str_split( $hex, 2 )
			);
			return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
		};
		$la = $luminance( $a );
		$lb = $luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}
}
