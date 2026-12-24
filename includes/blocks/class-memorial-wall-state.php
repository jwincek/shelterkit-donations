<?php
/**
 * The Memorial Wall's derived state, worked out on the server.
 *
 * Before WordPress sends a page, it processes each interactive block's
 * directives, reading only state and context. These closures mirror the
 * getters in assets/js/stores/memorials.js that the wall's controls, count
 * and pagination bind to, so the server pass keeps what render.php prints
 * (#172). The cards need none: render.php prints them itself and marks them
 * data-wp-each-child, so WordPress leaves them and their template alone.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks;

use Closure;

defined( 'ABSPATH' ) || exit;

/**
 * Server versions of the memorials store's listing getters.
 */
final class Memorial_Wall_State {

    /**
     * The wall's store namespace.
     */
    public const STORE = 'shelter-donations/memorials';

    /**
     * The query parameters the wall reads, in the order the script adds them.
     */
    public const PARAMS = [ 'memorial-page', 'memorial-type', 'memorial-dedication', 'memorial-year', 'memorial-search' ];

    /**
     * Whether a value reads as true in JavaScript.
     *
     * @param mixed $value The value.
     */
    private static function truthy( $value ): bool {
        return ! ( null === $value || false === $value || '' === $value || 0 === $value || 0.0 === $value );
    }

    /**
     * The page the wall shows, as the script reads `ctx.page ?? 0`.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    private static function page( array $context ): int {
        return (int) ( $context['page'] ?? 0 );
    }

    /**
     * The wall's page count, as the script reads `ctx.totalPages ?? 0`.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    private static function total_pages( array $context ): int {
        return (int) ( $context['totalPages'] ?? 0 );
    }

    /**
     * Whether a search or filter narrows the wall.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function has_active_filters( array $context ): bool {
        $filters    = (array) ( $context['filters'] ?? [] );
        $type       = $filters['type'] ?? null;
        $dedication = $filters['dedication'] ?? null;
        return self::truthy( $filters['search'] ?? null )
            || ( self::truthy( $type ) && 'all' !== $type )
            || ( self::truthy( $dedication ) && 'all' !== $dedication )
            || self::truthy( $filters['year'] ?? null );
    }

    /**
     * Whether the wall has nothing to show, once it has loaded.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function is_empty( array $context ): bool {
        return ! self::truthy( $context['isLoading'] ?? null ) && empty( $context['items'] );
    }

    /**
     * Whether a page comes before this one.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function has_prev( array $context ): bool {
        return self::page( $context ) > 1;
    }

    /**
     * Whether a page comes after this one: the script's hasNext and hasMore.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function has_next( array $context ): bool {
        return self::page( $context ) < self::total_pages( $context );
    }

    /**
     * Whether the paged style shows its pagination: more than one page.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function show_paged_pagination( array $context ): bool {
        return self::total_pages( $context ) > 1;
    }

    /**
     * The count above the wall, such as "12 memorials", or what it says
     * while results load.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function results_text( array $context ): string {
        if ( self::truthy( $context['isLoading'] ?? null ) ) {
            return empty( $context['items'] )
                ? __( 'Loading…', 'shelterkit-donations' )
                : __( 'Updating…', 'shelterkit-donations' );
        }
        $total = max( 0, (int) floor( (float) ( $context['total'] ?? 0 ) ) );
        /* translators: %d: number of memorials. */
        return sprintf( _n( '%d memorial', '%d memorials', $total, 'shelterkit-donations' ), $total );
    }

    /**
     * The Load More style's line, such as "Showing 12 of 30 items".
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function pagination_info( array $context ): string {
        $items   = $context['items'] ?? [];
        $showing = is_array( $items ) ? count( $items ) : 0;
        $total   = (int) ( $context['total'] ?? 0 );
        return sprintf(
            /* translators: 1: number of memorials shown; 2: number of memorials found. */
            _n( 'Showing %1$d of %2$d item', 'Showing %1$d of %2$d items', max( 0, $total ), 'shelterkit-donations' ),
            $showing,
            $total
        );
    }

    /**
     * The paged style's line, such as "Page 2 of 5".
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function paged_info( array $context ): string {
        return sprintf(
            /* translators: 1: current page number, 2: total pages */
            __( 'Page %1$d of %2$d', 'shelterkit-donations' ),
            (int) ( $context['page'] ?? 1 ),
            (int) ( $context['totalPages'] ?? 1 )
        );
    }

    /**
     * The address of one of the wall's pages with its filters, as the
     * script's buildFilterUrl() builds it: the page's address without the
     * wall's parameters, then the page and each filter in use, encoded, so a
     * search for "Max & Bella" stays one parameter. The script starts from
     * the browser's full address and this from the page's own, so they write
     * the same address in different forms.
     *
     * @param array<string, mixed> $context The wall's context.
     * @param int                  $page    The page to link to.
     */
    public static function page_url( array $context, int $page ): string {
        $filters = (array) ( $context['filters'] ?? [] );
        $params  = [];
        if ( $page > 1 ) {
            $params['memorial-page'] = $page;
        }
        foreach ( [ 'type', 'dedication' ] as $key ) {
            $value = $filters[ $key ] ?? null;
            if ( self::truthy( $value ) && 'all' !== $value ) {
                $params[ 'memorial-' . $key ] = $value;
            }
        }
        foreach ( [ 'year', 'search' ] as $key ) {
            if ( self::truthy( $filters[ $key ] ?? null ) ) {
                $params[ 'memorial-' . $key ] = $filters[ $key ];
            }
        }
        $base = remove_query_arg( self::PARAMS, (string) ( $context['config']['baseUrl'] ?? '' ) );
        return $params ? add_query_arg( array_map( static fn ( $value ): string => rawurlencode( (string) $value ), $params ), $base ) : $base;
    }

    /**
     * The Previous link's address, empty on the first page.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function prev_page_url( array $context ): string {
        return self::has_prev( $context ) ? self::page_url( $context, self::page( $context ) - 1 ) : '';
    }

    /**
     * The Next link's address, empty on the last page.
     *
     * @param array<string, mixed> $context The wall's context.
     */
    public static function next_page_url( array $context ): string {
        return self::has_next( $context ) ? self::page_url( $context, self::page( $context ) + 1 ) : '';
    }

    /**
     * What the wall's own markup reads, as the getters in memorials.js work
     * it out from the wall's context.
     *
     * @return array<string, Closure>
     */
    public static function state(): array {
        $context = static fn (): array => (array) wp_interactivity_get_context( self::STORE );

        return [
            'hasActiveFilters'    => static fn (): bool => self::has_active_filters( $context() ),
            'isEmpty'             => static fn (): bool => self::is_empty( $context() ),
            'hasPrev'             => static fn (): bool => self::has_prev( $context() ),
            'hasNext'             => static fn (): bool => self::has_next( $context() ),
            'hasMore'             => static fn (): bool => self::has_next( $context() ),
            'showPagedPagination' => static fn (): bool => self::show_paged_pagination( $context() ),
            'resultsText'         => static fn (): string => self::results_text( $context() ),
            'paginationInfo'      => static fn (): string => self::pagination_info( $context() ),
            'pagedInfo'           => static fn (): string => self::paged_info( $context() ),
            'prevPageUrl'         => static fn (): string => self::prev_page_url( $context() ),
            'nextPageUrl'         => static fn (): string => self::next_page_url( $context() ),
        ];
    }
}
