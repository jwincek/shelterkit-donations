<?php
/**
 * The giving forms' derived state, worked out on the server.
 *
 * Before WordPress sends a page, it processes each interactive block's
 * directives, reading state and context only. Bound to a value only the
 * script had, a directive lost what render.php printed (#172). Each value
 * here is a closure, so WordPress works it out per element from the element's
 * context, and tells the script the value was derived: once the script runs,
 * the getter of the same name in assets/js/stores takes over. Each mirrors
 * that getter, given the state render.php starts the form with.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks;

use Closure;

use function Starter_Shelter\Helpers\format_currency;

defined( 'ABSPATH' ) || exit;

/**
 * Server versions of the form stores' getters.
 */
final class Form_State {

    /**
     * This form's state, as the store's `state.form` getter reads it: the
     * entry under `forms` for the element's `formId`.
     *
     * @param string $store_namespace The form's store namespace.
     * @return array<string, mixed>
     */
    public static function form( string $store_namespace ): array {
        $context = wp_interactivity_get_context( $store_namespace );
        $forms   = wp_interactivity_state( $store_namespace )['forms'] ?? [];
        $form    = $forms[ (string) ( $context['formId'] ?? '' ) ] ?? null;
        return is_array( $form ) ? $form : [];
    }

    /**
     * The number a field's text starts with, as parseAmount() in
     * assets/js/stores/utils.js reads it: JavaScript's parseFloat(), never
     * negative.
     *
     * @param mixed $value The field's value.
     */
    public static function parse_amount( $value ): float {
        if ( is_int( $value ) || is_float( $value ) ) {
            return max( 0.0, (float) $value );
        }
        if ( ! is_string( $value ) || ! preg_match( '/^\s*[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/', $value, $match ) ) {
            return 0.0;
        }
        return max( 0.0, (float) $match[0] );
    }

    /**
     * The gift as the form stands: a chosen amount, else the custom one
     * (getEffectiveAmount() in form-base.js).
     *
     * @param array<string, mixed> $form The form's state.
     */
    public static function amount( array $form ): float {
        $amount = $form['amount'] ?? 0;
        return $amount ? (float) $amount : self::parse_amount( $form['customAmount'] ?? '' );
    }

    /**
     * Whether a gift of this amount can go to the cart: at least the form's
     * minimum, with its product set up (canProceed in the donation and
     * memorial stores).
     *
     * @param float                $amount  The gift.
     * @param array<string, mixed> $context The form's context.
     */
    public static function amount_can_proceed( float $amount, array $context ): bool {
        $minimum = (float) ( $context['minAmount'] ?? 0 );
        return $amount >= ( $minimum ? $minimum : 1.0 ) && ! empty( $context['productConfigured'] );
    }

    /**
     * Whether a preset amount button shows as chosen.
     *
     * @param array<string, mixed> $form          The form's state.
     * @param mixed                $button_amount The button's amount.
     */
    public static function is_amount_selected( array $form, $button_amount ): bool {
        return isset( $form['amount'] ) && is_numeric( $button_amount )
            && (float) $form['amount'] === (float) $button_amount
            && empty( $form['customAmount'] );
    }

    /**
     * What every form's partials read: the form itself, for `state.form.*`,
     * and the anonymous toggle's explainer.
     *
     * @param string $store_namespace The form's store namespace.
     * @return array<string, Closure>
     */
    public static function common( string $store_namespace ): array {
        return [
            'form'                 => static fn (): array => self::form( $store_namespace ),
            'isAnonymousExplainer' => static fn (): bool => ! empty( self::form( $store_namespace )['isAnonymous'] ),
        ];
    }

    /**
     * The amount buttons and the gift summary, for the forms with the
     * amount selector (registerAmountCallbacks() in form-base.js).
     *
     * @param string $store_namespace The form's store namespace.
     * @return array<string, Closure>
     */
    public static function amounts( string $store_namespace ): array {
        return [
            'displayAmount'    => static fn (): string => format_currency( self::amount( self::form( $store_namespace ) ) ),
            'isAmountSelected' => static fn (): bool => self::is_amount_selected(
                self::form( $store_namespace ),
                wp_interactivity_get_context( $store_namespace )['buttonAmount'] ?? null
            ),
        ];
    }
}
