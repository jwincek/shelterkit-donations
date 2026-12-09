<?php
/**
 * Interactivity API - shared configuration.
 *
 * Each block declares its own viewScriptModule in block.json, which imports
 * the store module it needs by ID (see script-modules.php), and each
 * block's render.php seeds the state it needs. This file registers the
 * configuration every store shares, via wp_interactivity_config().
 *
 * @package Starter_Shelter
 * @subpackage Blocks
 * @since 2.0.0
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks;

defined( 'ABSPATH' ) || exit;

/*
 =========================================================================
   1. SHARED CONFIGURATION
   =========================================================================
   */

/**
 * Register Interactivity API configuration.
 *
 * Shared across every store namespace via getConfig( 'shelterkit-donations' ).
 *
 * @since 2.0.0
 */
function register_interactivity_config(): void {
    // Always register config — the guard is too fragile ($post may not be
    // set yet, or blocks may be rendered outside the main query). The config
    // is lightweight and only outputs when a block actually renders.
    // Decoded: WooCommerce returns HTML entities ("&euro;"), and the client
    // writes these values as text, where an entity shows literally.
    $has_wc            = function_exists( 'get_woocommerce_price_format' );
    $currency_decimals = $has_wc ? wc_get_price_decimals() : 2;

    wp_interactivity_config( 'shelterkit-donations', [
        // API.
        'restUrl'   => rest_url( 'shelter-donations/v1/' ),
        // Only for a logged-in visitor, whose requests it authenticates.
        // WordPress refuses a request carrying a dead nonce even from a
        // visitor who isn't logged in, and a page served from a cache keeps
        // its nonce after it dies, a day later (#88).
        'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
        'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
        // The forms ask for a fresh one when this has died (#88).
        'cartNonce' => wp_create_nonce( 'sd_add_to_cart' ),

        // User context.
        'donorId'  => get_current_user_donor_id(),
        'isAdmin'  => current_user_can( 'manage_options' ),
        'userId'   => get_current_user_id(),

        // Currency.
        // The same settings Helpers\format_currency() uses, so the client and
        // the server format an amount identically (#28). `format` is
        // WooCommerce's price format: %1$s is the symbol, %2$s the number.
        'currency' => [
            'symbol'      => \Starter_Shelter\Helpers\currency_symbol(),
            'position'    => \Starter_Shelter\Helpers\currency_symbol_after() ? 'after' : 'before',
            'decimals'    => $currency_decimals,
            'format'      => $has_wc ? html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ) : '%1$s%2$s',
            'decimalSep'  => $has_wc ? wc_get_price_decimal_separator() : '.',
            'thousandSep' => $has_wc ? wc_get_price_thousand_separator() : ',',
        ],

        // Counts, written as Helpers\format_number() writes them on the
        // server: with the site language's separators (#125).
        'number'   => \Starter_Shelter\Helpers\number_separators(),

        // WooCommerce URLs.
        'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '/checkout/',
        'cartUrl'     => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '/cart/',

        // Behaviour.
        'autoRedirectToCheckout' => (bool) apply_filters( 'starter_shelter_auto_redirect_checkout', false ),

        // Product IDs.
        'products' => [
            'donation'           => (int) get_option( 'skdon_donation_product_id', 0 ),
            'memorial'           => (int) get_option( 'skdon_memorial_product_id', 0 ),
            'membership'         => (int) get_option( 'skdon_membership_product_id', 0 ),
            'businessMembership' => (int) get_option( 'skdon_business_membership_product_id', 0 ),
        ],

        // Every string the stores show, translated here: script modules
        // can't load translations themselves before WordPress 7.0. A key a
        // store asks for that is missing here shows its English fallback,
        // so ScriptStringsTest checks both lists match (#124). Where
        // render.php prints the same text first, the string is the same.
        'i18n' => [
            // Cart and errors.
            'addedToCart'       => __( 'Added to cart successfully!', 'shelterkit-donations' ),
            'errorHonoreeName'  => __( 'Please enter the honoree name.', 'shelterkit-donations' ),
            'errorFamilyName'   => __( 'Please enter the family contact name.', 'shelterkit-donations' ),
            'errorInvalidEmail' => __( 'Please enter a valid email address.', 'shelterkit-donations' ),
            'errorSelectTier'   => __( 'Please select a membership level.', 'shelterkit-donations' ),
            'errorInvalidTier'  => __( 'Selected tier is not available.', 'shelterkit-donations' ),
            'errorBusinessName' => __( 'Please enter your business name.', 'shelterkit-donations' ),
            'errorLogoType'     => __( 'Please upload a PNG or JPG file.', 'shelterkit-donations' ),
            'errorLogoSize'     => __( 'Logo must be under 2MB.', 'shelterkit-donations' ),
            'errorGeneric'      => __( 'Could not add to cart. Please try again.', 'shelterkit-donations' ),
            'errorNetwork'      => __( 'Network error. Please check your connection.', 'shelterkit-donations' ),
            'errorTimeout'      => __( 'Request timed out. Please try again.', 'shelterkit-donations' ),
            'errorStalePage'    => __( 'This page is out of date. Please reload it and try again.', 'shelterkit-donations' ),
            /* translators: %s: the smallest gift the form accepts, with its currency symbol, e.g. "$10.00". */
            'minAmountIs'       => __( 'The minimum gift amount is %s.', 'shelterkit-donations' ),
            /* translators: %s: the largest gift the form accepts, with its currency symbol, e.g. "$100,000.00". */
            'maxAmountIs'       => __( 'The maximum gift amount is %s.', 'shelterkit-donations' ),

            // Memorial Form.
            'inHonorOf'         => __( 'In Honor Of', 'shelterkit-donations' ),
            'inMemoryOf'        => __( 'In Memory Of', 'shelterkit-donations' ),
            'personName'        => __( "Person's Name", 'shelterkit-donations' ),
            'petName'           => __( "Pet's Name", 'shelterkit-donations' ),
            'pet'               => __( 'Pet', 'shelterkit-donations' ),

            // Membership Form.
            'individualMembership'    => __( 'Individual Membership', 'shelterkit-donations' ),
            'businessMembership'      => __( 'Business Membership', 'shelterkit-donations' ),
            'yourName'                => __( 'Your Name', 'shelterkit-donations' ),
            'yourNamePlaceholder'     => __( 'Enter your name...', 'shelterkit-donations' ),
            'yourNameHelp'            => __( 'How your name will appear on our membership records.', 'shelterkit-donations' ),
            'businessName'            => __( 'Business Name', 'shelterkit-donations' ),
            'businessNamePlaceholder' => __( 'Enter your business name...', 'shelterkit-donations' ),
            'businessNameHelp'        => __( 'Your business name as it will appear on our website.', 'shelterkit-donations' ),

            // Memorial Wall.
            'loading'           => __( 'Loading…', 'shelterkit-donations' ),
            'updating'          => __( 'Updating…', 'shelterkit-donations' ),
            /* translators: 1: current page number, 2: total pages */
            'pagedInfo'         => __( 'Page %1$d of %2$d', 'shelterkit-donations' ),
            'typeHuman'         => __( 'Person', 'shelterkit-donations' ),
            'typePet'           => __( 'Pet', 'shelterkit-donations' ),
            'lightCandle'       => __( 'Light a candle', 'shelterkit-donations' ),
            /* translators: %s: name of the person or pet the memorial honors. */
            'lightCandleFor'    => __( 'Light a candle for %s', 'shelterkit-donations' ),
            /* translators: %s: name of the person or pet the memorial honors. */
            'removeCandleFor'   => __( 'Remove candle for %s', 'shelterkit-donations' ),

            // Business Slideshow.
            'pause'             => __( 'Pause', 'shelterkit-donations' ),
            'play'              => __( 'Play', 'shelterkit-donations' ),
        ],

        // Counts in each plural form of the site's language, with the form
        // each number takes, for utils.js plural() (#130). A pair for 1 and
        // for 2 was wrong in languages with more forms. ScriptStringsTest
        // checks this list against the stores, as it does i18n.
        'plurals'  => [
            /* translators: %d: number of memorials. */
            'memorials'      => \Starter_Shelter\Helpers\plural_forms( static fn ( int $n ): string => _n( '%d memorial', '%d memorials', $n, 'shelterkit-donations' ) ),
            /* translators: %d: number of candles lit. */
            'candles'        => \Starter_Shelter\Helpers\plural_forms( static fn ( int $n ): string => _n( '%d candle', '%d candles', $n, 'shelterkit-donations' ) ),
            /* translators: 1: number of memorials shown; 2: number of memorials found. */
            'paginationInfo' => \Starter_Shelter\Helpers\plural_forms( static fn ( int $n ): string => _n( 'Showing %1$d of %2$d item', 'Showing %1$d of %2$d items', $n, 'shelterkit-donations' ) ),
        ],

        // Feature flags.
        'features' => [
            'enableRouterNavigation' => true,
            'enableAutoRefresh'      => false,
            'debugMode'              => defined( 'WP_DEBUG' ) && WP_DEBUG,
        ],
    ] );
}

/*
 =========================================================================
   2. HELPER FUNCTIONS
   =========================================================================
   */

// get_current_user_donor_id() lives in register-bindings.php (single source
// of truth with transient caching). Both files share the same namespace so
// the function is available here without a separate import.

/*
 =========================================================================
   3. HOOKS
   =========================================================================
   */

// Shared configuration: REST URL and nonce for apiRequest(), the donor id,
// and the store's currency format (#28). It was hooked to
// `wp_interactivity_init`, an action nothing fires, so it was never printed
// (#119 removed the state seeding hooked there too): every store read an
// empty config, formatted money as "$", and sent REST requests to
// "undefined…". Front-end page loads are where blocks render and the
// script-module data is printed.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\register_interactivity_config', 15 );

// starter_shelter_register_block_bindings() requires this file at init
// priority 20, so a hook on `init` added here would never run. A
// script-module registration hooked that way never did (#119).
