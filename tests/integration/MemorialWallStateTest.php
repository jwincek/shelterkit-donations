<?php
/**
 * The server works out the Memorial Wall's state as its script does (#172).
 *
 * WordPress works out the wall's count, controls and pagination on the
 * server from Memorial_Wall_State, then the script's getters take over.
 * Where they disagree, the wall changes by itself when the script runs. The
 * cases are in tests/fixtures/memorial-wall-state.json, which
 * tests/js/memorial-wall-state.test.mjs checks the script against. These run
 * with WordPress loaded, for _n() and add_query_arg().
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use Starter_Shelter\Blocks\Memorial_Wall_State;
use WP_UnitTestCase;

final class MemorialWallStateTest extends WP_UnitTestCase {

	/**
	 * One list of the shared cases, by its case names.
	 *
	 * @param string $kind The list's key in the fixture.
	 * @return array<string, array<int, mixed>>
	 */
	private static function cases( string $kind ): array {
		$fixture = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/memorial-wall-state.json' ), true, 512, JSON_THROW_ON_ERROR );
		$cases   = [];
		foreach ( $fixture[ $kind ] as $case ) {
			$name = $case['case'];
			unset( $case['case'] );
			$cases[ $name ] = array_values( $case );
		}
		return $cases;
	}

	public static function filters(): array {
		return self::cases( 'hasActiveFilters' );
	}

	public static function emptiness(): array {
		return self::cases( 'isEmpty' );
	}

	public static function pages(): array {
		return self::cases( 'pages' );
	}

	public static function counts(): array {
		return self::cases( 'resultsText' );
	}

	public static function load_more_lines(): array {
		return self::cases( 'paginationInfo' );
	}

	public static function paged_lines(): array {
		return self::cases( 'pagedInfo' );
	}

	public static function page_urls(): array {
		return self::cases( 'pageUrls' );
	}

	/**
	 * @dataProvider filters
	 *
	 * @param array<string, mixed> $context The wall's context.
	 * @param bool                 $active  Whether the script shows Clear.
	 */
	public function test_a_search_or_filter_narrows_the_wall( array $context, bool $active ): void {
		$this->assertSame( $active, Memorial_Wall_State::has_active_filters( $context ) );
	}

	/**
	 * @dataProvider emptiness
	 *
	 * @param array<string, mixed> $context The wall's context.
	 * @param bool                 $empty   Whether the script calls it empty.
	 */
	public function test_the_wall_is_empty_once_it_has_loaded_nothing( array $context, bool $empty ): void {
		$this->assertSame( $empty, Memorial_Wall_State::is_empty( $context ) );
	}

	/**
	 * @dataProvider pages
	 *
	 * @param array<string, mixed> $context    The wall's context.
	 * @param bool                 $has_prev   Whether a page comes before.
	 * @param bool                 $has_next   Whether a page comes after: also Load More.
	 * @param bool                 $pagination Whether the paged style shows its pagination.
	 */
	public function test_the_pages_before_and_after_this_one( array $context, bool $has_prev, bool $has_next, bool $pagination ): void {
		$this->assertSame( $has_prev, Memorial_Wall_State::has_prev( $context ), 'hasPrev' );
		$this->assertSame( $has_next, Memorial_Wall_State::has_next( $context ), 'hasNext' );
		$this->assertSame( $pagination, Memorial_Wall_State::show_paged_pagination( $context ), 'showPagedPagination' );
	}

	/**
	 * @dataProvider counts
	 *
	 * @param array<string, mixed> $context The wall's context.
	 * @param string               $text    The count the script shows.
	 */
	public function test_the_count_above_the_wall( array $context, string $text ): void {
		$this->assertSame( $text, Memorial_Wall_State::results_text( $context ) );
	}

	/**
	 * @dataProvider load_more_lines
	 *
	 * @param array<string, mixed> $context The wall's context.
	 * @param string               $text    The line the script shows.
	 */
	public function test_the_load_more_line( array $context, string $text ): void {
		$this->assertSame( $text, Memorial_Wall_State::pagination_info( $context ) );
	}

	/**
	 * @dataProvider paged_lines
	 *
	 * @param array<string, mixed> $context The wall's context.
	 * @param string               $text    The line the script shows.
	 */
	public function test_the_paged_line( array $context, string $text ): void {
		$this->assertSame( $text, Memorial_Wall_State::paged_info( $context ) );
	}

	/**
	 * The Previous and Next addresses: the page's own path, then each
	 * parameter, decoded, in order. The script writes them as full
	 * addresses and encodes them differently, which the browser reads the
	 * same.
	 *
	 * @dataProvider page_urls
	 *
	 * @param array<string, mixed>     $context The wall's context.
	 * @param list<list<string>>|null  $prev    The Previous link's parameters, or null for none.
	 * @param list<list<string>>|null  $next    The Next link's parameters, or null for none.
	 */
	public function test_the_previous_and_next_addresses( array $context, ?array $prev, ?array $next ): void {
		$path = (string) wp_parse_url( $context['config']['baseUrl'], PHP_URL_PATH );
		foreach ( [ 'prev' => [ $prev, Memorial_Wall_State::prev_page_url( $context ) ], 'next' => [ $next, Memorial_Wall_State::next_page_url( $context ) ] ] as $which => [ $expected, $url ] ) {
			if ( null === $expected ) {
				$this->assertSame( '', $url, "$which: none" );
				continue;
			}
			$this->assertSame( $path, wp_parse_url( $url, PHP_URL_PATH ), "$which: the page's path" );
			$this->assertSame( $expected, self::pairs( $url ), "$which: its parameters" );
		}
	}

	/**
	 * A search with "&" in it stays one parameter, as the script writes it.
	 */
	public function test_a_search_with_an_ampersand_stays_one_parameter(): void {
		$url = Memorial_Wall_State::next_page_url(
			[
				'page'       => 1,
				'totalPages' => 2,
				'filters'    => [ 'search' => 'Max & Bella' ],
				'config'     => [ 'baseUrl' => '/memorials/' ],
			]
		);
		$this->assertSame( '/memorials/?memorial-page=2&memorial-search=Max%20%26%20Bella', $url );
	}

	/**
	 * The wall's text on the server reads as the script's does in the site's
	 * language. A block theme renders the wall before the script's strings
	 * are registered, so the server has its own copies.
	 */
	public function test_the_server_and_the_script_word_the_wall_alike(): void {
		$mark = static fn ( string $translation ): string => '«' . $translation . '»';
		add_filter( 'gettext_shelterkit-donations', $mark );
		add_filter( 'ngettext_shelterkit-donations', $mark );

		\Starter_Shelter\Blocks\register_interactivity_config();
		$config = wp_interactivity_config( 'shelterkit-donations' );
		$i18n   = $config['i18n'] ?? [];
		// As the script's plural() picks a form.
		$form = static function ( string $key, int $n ) use ( $config ): string {
			$known = $config['plurals'][ $key ] ?? [];
			return (string) ( $known['forms'][ (int) ( $known['index'][ $n ] ?? -1 ) ] ?? '' );
		};

		$this->assertSame( $i18n['loading'] ?? null, Memorial_Wall_State::results_text( [ 'isLoading' => true, 'items' => [] ] ) );
		$this->assertSame( $i18n['updating'] ?? null, Memorial_Wall_State::results_text( [ 'isLoading' => true, 'items' => [ [ 'id' => 1 ] ] ] ) );
		$this->assertSame( sprintf( (string) ( $i18n['pagedInfo'] ?? '' ), 2, 3 ), Memorial_Wall_State::paged_info( [ 'page' => 2, 'totalPages' => 3 ] ) );
		foreach ( [ 1, 5 ] as $n ) {
			$this->assertSame( sprintf( $form( 'memorials', $n ), $n ), Memorial_Wall_State::results_text( [ 'total' => $n ] ), "$n memorials" );
			$this->assertSame( sprintf( $form( 'paginationInfo', $n ), 1, $n ), Memorial_Wall_State::pagination_info( [ 'items' => [ [ 'id' => 1 ] ], 'total' => $n ] ), "1 of $n" );
		}
		$this->assertStringStartsWith( '«', Memorial_Wall_State::results_text( [ 'total' => 5 ] ), 'Translated.' );
	}

	/**
	 * An address's query parameters, decoded, in order.
	 *
	 * @return list<list<string>>
	 */
	private static function pairs( string $url ): array {
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$pairs = [];
		foreach ( '' === $query ? [] : explode( '&', $query ) as $part ) {
			[ $key, $value ] = array_pad( explode( '=', $part, 2 ), 2, '' );
			$pairs[]         = [ urldecode( $key ), urldecode( $value ) ];
		}
		return $pairs;
	}
}
