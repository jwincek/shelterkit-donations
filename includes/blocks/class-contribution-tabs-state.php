<?php
/**
 * Contribution Tabs' derived state, worked out on the server.
 *
 * Before WordPress sends a page, it processes each interactive block's
 * directives, reading only state and context. The tabs and their panels show
 * which one is chosen through `state.isActiveTab`, which
 * blocks/contribution-tabs/view.js defines for the browser; this closure
 * gives the server pass the same answer, so it keeps what render.php prints
 * (#172). The forms in the panels bring their own.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks;

use Closure;

defined( 'ABSPATH' ) || exit;

/**
 * Server versions of the tabs store's getters.
 */
final class Contribution_Tabs_State {

    /**
     * The tabs' store namespace.
     */
    public const STORE = 'shelter-donations/contribution-tabs';

    /**
     * Whether a tab, or its panel, is the chosen one: its block's active tab
     * is its own index. render.php writes both as whole numbers, and a tab
     * with anything else is never the chosen one, here or in the script.
     *
     * @param array<string, mixed> $state   The tabs' state.
     * @param array<string, mixed> $context The tab's or panel's context: its block's id and its index.
     */
    public static function is_active_tab( array $state, array $context ): bool {
        $block = $context['blockId'] ?? null;
        $index = $context['tabIndex'] ?? null;
        if ( ! is_string( $block ) || ! is_int( $index ) ) {
            return false;
        }
        $tab = $state['tabs'][ $block ] ?? null;
        return is_array( $tab ) && $index === ( $tab['activeTab'] ?? null );
    }

    /**
     * What the tabs' markup reads, as view.js works it out.
     *
     * @return array<string, Closure>
     */
    public static function state(): array {
        return [
            'isActiveTab' => static fn (): bool => self::is_active_tab(
                (array) wp_interactivity_state( self::STORE ),
                (array) wp_interactivity_get_context( self::STORE )
            ),
        ];
    }
}
