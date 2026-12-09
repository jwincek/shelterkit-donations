/**
 * ShelterKit Donations - Shared Utilities
 *
 * Common functions used across all stores.
 * Uses ES modules for WordPress 6.9 Script Modules.
 *
 * @package Starter_Shelter
 * @since 2.0.0
 */

import { getConfig } from '@wordpress/interactivity';

/**
 * Get shared configuration.
 * @returns {Object} Configuration object.
 */
export function getSharedConfig() {
    return getConfig( 'shelterkit-donations' ) || {};
}

/**
 * Format an amount in the store's currency, exactly as the server's
 * Helpers\format_currency() does: WooCommerce's symbol, price format,
 * decimals and separators, from the shared config (#28).
 *
 * @param {number} amount - The amount to format.
 * @returns {string} Formatted currency string, e.g. "$1,234.50" or "1.234,50 €".
 */
export function formatCurrency( amount ) {
    const config = getSharedConfig();
    const {
        symbol = '$',
        position = 'before',
        decimals = 2,
        decimalSep = '.',
        thousandSep = ',',
        format = position === 'before' ? '%1$s%2$s' : '%2$s%1$s',
    } = config?.currency || {};

    const value = parseFloat( amount ) || 0;
    const number = separate( Math.abs( value ), decimals, decimalSep, thousandSep );

    return ( value < 0 ? '-' : '' ) + format.replace( '%1$s', symbol ).replace( '%2$s', number );
}

/**
 * Format a count, or another plain number, with the site language's
 * separators, as the server's Helpers\format_number() does (#125).
 *
 * @param {number} value    - The number.
 * @param {number} decimals - Decimals to show.
 * @returns {string} Formatted number, e.g. "1,234" or "1.234".
 */
export function formatNumber( value, decimals = 0 ) {
    const { decimalSep = '.', thousandSep = ',' } = getSharedConfig()?.number || {};
    const number = parseFloat( value ) || 0;
    return ( number < 0 ? '-' : '' ) + separate( Math.abs( number ), decimals, decimalSep, thousandSep );
}

/**
 * Write a positive number with the given decimals and separators.
 *
 * @param {number} value       - The number.
 * @param {number} decimals    - Decimals to show.
 * @param {string} decimalSep  - Decimal separator.
 * @param {string} thousandSep - Thousands separator.
 * @returns {string} The number, e.g. "1,234.50".
 */
function separate( value, decimals, decimalSep, thousandSep ) {
    const [ whole, fraction ] = value.toFixed( decimals ).split( '.' );
    return whole.replace( /\B(?=(\d{3})+(?!\d))/g, thousandSep ) + ( fraction ? decimalSep + fraction : '' );
}

/**
 * Debounce function execution.
 *
 * @param {Function} fn    - Function to debounce.
 * @param {number}   delay - Delay in milliseconds.
 * @returns {Function} Debounced function.
 */
export function debounce( fn, delay = 300 ) {
    let timeoutId;
    return function( ...args ) {
        clearTimeout( timeoutId );
        timeoutId = setTimeout( () => fn.apply( this, args ), delay );
    };
}

/**
 * The REST nonce fetched to replace the page's once it has died, or '' when
 * WordPress gave none, so later requests go without it; null until then (#88).
 */
let freshRestNonce = null;

/**
 * Make a REST API request, authenticated when the visitor is logged in.
 *
 * Only a logged-in visitor's page carries a nonce. A page served from a
 * cache keeps its nonce after it dies, a day later, and WordPress refuses a
 * request with a dead nonce ("Cookie check failed"). Then a logged-in
 * visitor gets a fresh nonce, and a read is made again without one, as any
 * visitor's would be (#88).
 *
 * @param {string} endpoint - API endpoint path.
 * @param {Object} options  - Fetch options.
 * @returns {Promise<Object>} Response data.
 */
export async function apiRequest( endpoint, options = {} ) {
    const config = getSharedConfig();
    const url = `${ config.restUrl }${ endpoint }`;
    const send = ( nonce ) => fetch( url, {
        method: 'GET',
        credentials: 'same-origin',
        ...options,
        headers: {
            'Content-Type': 'application/json',
            ...( nonce ? { 'X-WP-Nonce': nonce } : {} ),
            ...( options.headers || {} ),
        },
    } );

    const nonce = null !== freshRestNonce ? freshRestNonce : ( config.nonce || '' );
    let response = await send( nonce );

    if ( nonce && 403 === response.status ) {
        const refused = await response.clone().json().catch( () => ( {} ) );
        if ( 'rest_cookie_invalid_nonce' === refused.code ) {
            // WordPress's own action, by GET only; it answers only a
            // logged-in visitor, and admin-ajax.php sends no-cache headers.
            const ajaxUrl = new URL( config.ajaxUrl || '/wp-admin/admin-ajax.php', window.location.href );
            ajaxUrl.searchParams.set( 'action', 'rest-nonce' );
            const fresh = await fetch( ajaxUrl, { credentials: 'same-origin', cache: 'no-store' } )
                .then( ( r ) => ( r.ok ? r.text() : '' ) )
                .catch( () => '' );

            freshRestNonce = /^[a-f0-9]{10}$/.test( fresh.trim() ) ? fresh.trim() : '';
            // Without a nonce, only a read is made again: anything else
            // would be made as a visitor who isn't logged in.
            if ( freshRestNonce || 'GET' === ( options.method || 'GET' ).toUpperCase() ) {
                response = await send( freshRestNonce );
            }
        }
    }

    if ( ! response.ok ) {
        const error = await response.json().catch( () => ( {} ) );
        throw new Error( error.message || `Request failed: ${ response.status }` );
    }

    return response.json();
}

/**
 * POST request helper.
 *
 * @param {string} endpoint - API endpoint.
 * @param {Object} data     - Request body data.
 * @returns {Promise<Object>} Response data.
 */
export async function apiPost( endpoint, data = {} ) {
    return apiRequest( endpoint, {
        method: 'POST',
        body: JSON.stringify( data ),
    } );
}

/**
 * Submit form data via AJAX.
 *
 * @param {string}   action   - AJAX action name.
 * @param {FormData} formData - Form data to submit.
 * @returns {Promise<Object>} Response data.
 */
export async function ajaxSubmit( action, formData ) {
    const config = getSharedConfig();
    
    if ( ! ( formData instanceof FormData ) ) {
        formData = new FormData();
    }
    
    formData.append( 'action', action );
    
    const response = await fetch( config.ajaxUrl, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    } );

    return response.json();
}

/**
 * Get i18n string from config.
 *
 * The server translates each string into `i18n` in the shared config
 * (includes/blocks/register-stores.php). Script modules can't load
 * translations themselves before WordPress 7.0. The fallback shows only if
 * the key is missing, so every key used here must be provided there (#124).
 *
 * @param {string} key     - Translation key.
 * @param {string} fallback - Fallback text.
 * @returns {string} Translated string.
 */
export function __( key, fallback = '' ) {
    const config = getSharedConfig();
    return config?.i18n?.[ key ] || fallback || key;
}

/**
 * Fill a translated string's placeholders, as PHP's sprintf() does for the
 * ones translations use: %s, %d and numbered %1$s, %2$d.
 *
 * @param {string} template - The string, e.g. "Page %1$d of %2$d".
 * @param {...*}   args     - The values, in order.
 * @returns {string} The string with its placeholders filled.
 */
export function sprintf( template, ...args ) {
    let next = 0;
    return String( template ).replace( /%(?:(\d+)\$)?([sd%])/g, ( match, position, type ) => {
        if ( '%' === type ) {
            return '%';
        }
        const value = args[ position ? position - 1 : next++ ];
        return 'd' === type ? String( parseInt( value, 10 ) || 0 ) : String( value ?? '' );
    } );
}

/**
 * A count's text in the site's language, in the plural form the count takes,
 * with its placeholders filled in (#130).
 *
 * The config's `plurals` holds each form of the text and which form each
 * number from 0 to 199 takes (Helpers\plural_forms()). A language's plural
 * rule looks only at the number, its last digit and its last two digits, so
 * from 200 on a number takes the form of 100 plus its last two digits.
 *
 * @param {string} key    - The text's key in the config's `plurals`.
 * @param {string} one    - English for 1, if the config lacks the key.
 * @param {string} many   - English for any other number.
 * @param {number} count  - The number that chooses the form.
 * @param {...*}   values - What fills the placeholders; the count if none.
 * @returns {string} The text.
 */
export function plural( key, one, many, count, ...values ) {
    const n      = Math.max( 0, Math.floor( Number( count ) || 0 ) );
    const filler = values.length ? values : [ n ];
    const known  = getSharedConfig()?.plurals?.[ key ];
    const form   = known?.forms?.[ Number( known.index?.[ n < 200 ? n : 100 + ( n % 100 ) ] ) ];
    return sprintf( form ?? ( 1 === n ? one : many ), ...filler );
}

/**
 * Validate email format.
 *
 * @param {string} email - Email to validate.
 * @returns {boolean} True if valid.
 */
export function isValidEmail( email ) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );
}

/**
 * Sanitize text input.
 *
 * @param {string} text - Text to sanitize.
 * @returns {string} Sanitized text.
 */
export function sanitizeText( text ) {
    return String( text || '' ).trim().substring( 0, 1000 );
}

/**
 * Parse amount from string or number.
 *
 * @param {string|number} value - Value to parse.
 * @returns {number} Parsed amount.
 */
export function parseAmount( value ) {
    const num = parseFloat( value );
    return isNaN( num ) ? 0 : Math.max( 0, num );
}
