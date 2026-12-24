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
     * Whether a name is blank as JavaScript's String.prototype.trim() sees
     * it: nothing but whitespace, including Unicode spaces and line breaks.
     *
     * @param mixed $name The field's value.
     */
    public static function is_blank( $name ): bool {
        // With /u, \s is Unicode's whitespace; trim() also strips U+FEFF.
        return 1 === preg_match( '/^[\s\x{FEFF}]*$/u', (string) $name );
    }

    /**
     * The membership level chosen on this form, from the levels in its
     * context (getSelectedTier() in membership-form.js).
     *
     * @param array<string, mixed> $form    The form's state.
     * @param array<string, mixed> $context The form's context.
     * @return array<string, mixed>|null
     */
    public static function selected_tier( array $form, array $context ): ?array {
        $slug = $form['selectedTier'] ?? '';
        if ( ! is_string( $slug ) || '' === $slug ) {
            return null;
        }
        $tier = $context['tiers'][ (string) ( $form['membershipType'] ?? '' ) ][ $slug ] ?? null;
        return is_array( $tier ) ? $tier : null;
    }

    /**
     * A level's yearly price: its price, else its amount.
     *
     * @param array<string, mixed>|null $tier The level.
     */
    public static function tier_price( ?array $tier ): float {
        $price = $tier['price'] ?? 0;
        return (float) ( $price ? $price : ( $tier['amount'] ?? 0 ) );
    }

    /**
     * A level's name: its name, else its label.
     *
     * @param array<string, mixed>|null $tier The level.
     */
    public static function tier_name( ?array $tier ): string {
        $name = (string) ( $tier['name'] ?? '' );
        return '' !== $name ? $name : (string) ( $tier['label'] ?? '' );
    }

    /**
     * Whether a membership can go to the cart: a level chosen, a business
     * name for a business membership, and the product set up (canProceed in
     * membership-form.js).
     *
     * @param array<string, mixed> $form    The form's state.
     * @param array<string, mixed> $context The form's context.
     */
    public static function membership_can_proceed( array $form, array $context ): bool {
        if ( ! $form || ! empty( $form['isProcessing'] ) ) {
            return false;
        }
        $named = 'business' !== ( $form['membershipType'] ?? '' ) || ! self::is_blank( $form['donorName'] ?? '' );
        return ! empty( $form['selectedTier'] ) && $named && ! empty( $context['productConfigured'] );
    }

    /**
     * Whether a level's option shows as chosen: its slug is the form's
     * level, whichever type's list it is in, as the store compares them.
     *
     * @param array<string, mixed> $form      The form's state.
     * @param mixed                $tier_slug The option's slug.
     */
    public static function is_tier_selected( array $form, $tier_slug ): bool {
        return ( $form['selectedTier'] ?? null ) === $tier_slug;
    }

    /**
     * Whether the family level is chosen, which asks for every family
     * member's name.
     *
     * @param array<string, mixed> $form The form's state.
     */
    public static function is_family_tier( array $form ): bool {
        return 'individual' === ( $form['membershipType'] ?? '' ) && 'family' === ( $form['selectedTier'] ?? '' );
    }

    /**
     * The name field's label, placeholder and help, for a business or an
     * individual. register-stores.php gives the script the same strings,
     * as businessName, businessNamePlaceholder and so on.
     *
     * @param bool $business Whether the membership is a business's.
     * @return array{label: string, placeholder: string, help: string}
     */
    public static function donor_name_texts( bool $business ): array {
        return $business
            ? [
                'label'       => __( 'Business Name', 'shelterkit-donations' ),
                'placeholder' => __( 'Enter your business name...', 'shelterkit-donations' ),
                'help'        => __( 'Your business name as it will appear on our website.', 'shelterkit-donations' ),
            ]
            : [
                'label'       => __( 'Your Name', 'shelterkit-donations' ),
                'placeholder' => __( 'Enter your name...', 'shelterkit-donations' ),
                'help'        => __( 'How your name will appear on our membership records.', 'shelterkit-donations' ),
            ];
    }

    /**
     * What the Membership Form's template reads, as the getters in
     * membership-form.js work it out.
     *
     * @param string $store_namespace The form's store namespace.
     * @return array<string, Closure>
     */
    public static function membership( string $store_namespace ): array {
        $form     = static fn (): array => self::form( $store_namespace );
        $context  = static fn (): array => (array) wp_interactivity_get_context( $store_namespace );
        $business = static fn (): bool => 'business' === ( $form()['membershipType'] ?? '' );
        $tier     = static fn (): ?array => self::selected_tier( $form(), $context() );

        return [
            'canProceed'           => static fn (): bool => self::membership_can_proceed( $form(), $context() ),
            'hasTierSelected'      => static fn (): bool => ! empty( $form()['selectedTier'] ),
            'isFamilyTier'         => static fn (): bool => self::is_family_tier( $form() ),
            'hasLogo'              => static fn (): bool => ! empty( $form()['logoPreview'] ),
            'logoSrc'              => static fn (): ?string => empty( $form()['logoPreview'] ) ? null : (string) $form()['logoPreview'],
            'isBusinessMembership' => $business,
            'isIndividualType'     => static fn (): bool => 'individual' === ( $form()['membershipType'] ?? '' ),
            'isBusinessType'       => $business,
            'isTierSelected'       => static fn (): bool => self::is_tier_selected( $form(), $context()['tierSlug'] ?? null ),
            'donorNameLabel'       => static fn (): string => self::donor_name_texts( $business() )['label'],
            'donorNamePlaceholder' => static fn (): string => self::donor_name_texts( $business() )['placeholder'],
            'donorNameHelp'        => static fn (): string => self::donor_name_texts( $business() )['help'],
            'selectedTierName'     => static fn (): string => self::tier_name( $tier() ),
            'displayPrice'         => static fn (): string => format_currency( self::tier_price( $tier() ) ),
        ];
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
