<?php
/**
 * The smallest and largest gift the site takes online.
 *
 * @package Starter_Shelter
 * @subpackage Core
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Core;

use Starter_Shelter\Admin\Settings;
use Starter_Shelter\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * The site-wide limits on a donation or memorial gift, from Settings → General.
 *
 * A form's own Minimum and Maximum Amount are only known in the donor's
 * browser, so a request that skipped the form could give any amount from $1.
 * These are what the server checks, wherever the amount came from. A form can
 * be stricter than the site, but not looser.
 *
 * Memberships cost their level's price and aren't limited here. Neither are
 * gifts staff record by hand or import.
 */
final class Gift_Limits {

    /** The limits until they are changed, in the store's currency. */
    public const DEFAULT_MIN = 10;
    public const DEFAULT_MAX = 100000;

    /**
     * The smallest gift: never less than 1.
     */
    public static function minimum(): float {
        return max( 1.0, (float) Settings::get( 'min_gift_amount', self::DEFAULT_MIN ) );
    }

    /**
     * The largest gift: never less than the smallest.
     */
    public static function maximum(): float {
        $setting = (float) Settings::get( 'max_gift_amount', self::DEFAULT_MAX );

        /**
         * Filters the largest donation or memorial gift taken online.
         *
         * @param float $maximum The amount set under Settings → General.
         */
        return max( self::minimum(), (float) apply_filters( 'starter_shelter_max_donation_amount', $setting ) );
    }

    /**
     * Why an amount can't be given, or null when it can.
     *
     * @param float $amount The gift.
     */
    public static function error( float $amount ): ?string {
        if ( ! ( $amount > 0 ) ) {
            return __( 'Please enter a valid amount.', 'shelterkit-donations' );
        }

        $minimum = self::minimum();
        if ( $amount < $minimum ) {
            /* translators: %s: the smallest gift the form accepts, with its currency symbol, e.g. "$10.00". */
            return sprintf( __( 'The minimum gift amount is %s.', 'shelterkit-donations' ), Helpers\format_amount_label( $minimum ) );
        }

        $maximum = self::maximum();
        if ( $amount > $maximum ) {
            /* translators: %s: the largest gift the form accepts, with its currency symbol, e.g. "$100,000.00". */
            return sprintf( __( 'The maximum gift amount is %s.', 'shelterkit-donations' ), Helpers\format_amount_label( $maximum ) );
        }

        return null;
    }

    /**
     * The limits one form uses: its own, kept within the site's.
     *
     * @param float $minimum The form's Minimum Amount.
     * @param float $maximum The form's Maximum Amount.
     * @return array{0: int|float, 1: int|float} The minimum and the maximum.
     */
    public static function for_form( float $minimum, float $maximum ): array {
        $site_maximum = self::maximum();
        $minimum      = min( $site_maximum, max( self::minimum(), $minimum ) );
        $maximum      = max( $minimum, min( $site_maximum, $maximum ) );

        // Whole amounts as integers, as the block's attributes hold them.
        return array_map( static fn( float $limit ) => floor( $limit ) === $limit ? (int) $limit : $limit, [ $minimum, $maximum ] );
    }

    /**
     * The preset amounts a form can offer: those it wouldn't refuse.
     *
     * @param array     $presets The form's preset amounts.
     * @param int|float $minimum The form's minimum, from for_form().
     * @param int|float $maximum The form's maximum, from for_form().
     * @return array
     */
    public static function presets( array $presets, $minimum, $maximum ): array {
        return array_values( array_filter( $presets, static fn( $amount ) => $amount >= $minimum && $amount <= $maximum ) );
    }
}
