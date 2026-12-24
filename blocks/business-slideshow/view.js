/**
 * Business Member Slideshow — Interactivity view module.
 *
 * All slides are server-rendered into a flex track; this store only moves
 * an index and toggles play state. The track is shifted with a CSS
 * transform, off-screen slides are `inert`, and autoplay is driven by a
 * single interval managed in a watch (keyed per instance so multiple
 * blocks on a page don't clobber each other).
 *
 * @since   2.2.0
 */

import { store, getContext, getElement } from '@wordpress/interactivity';
import { __ } from '@shelterkit-donations/utils';

// Per-instance autoplay timers, keyed by the block's root element.
const timers = new WeakMap();

const prefersReducedMotion = () =>
	typeof window !== 'undefined' &&
	window.matchMedia &&
	window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

const { state } = store( 'shelter-donations/business-slideshow', {
	state: {
		/** Track offset for the current index (value for style.transform). */
		get trackTransform() {
			const ctx = getContext();
			return `translateX(-${ ( ctx.index ?? 0 ) * 100 }%)`;
		},

		/**
		 * What pressing the button will do. `isPlaying` is the visitor's
		 * choice, so the label doesn't change when the pointer holds the
		 * slides (#176).
		 */
		get playPauseLabel() {
			return getContext().isPlaying
				? __( 'pause', 'Pause' )
				: __( 'play', 'Play' );
		},

		get playPauseGlyph() {
			// ❚❚ when playing (click to pause), ▶ when paused (click to play).
			return getContext().isPlaying ? '❚❚' : '▶';
		},

		/** True for every slide that isn't the current one (drives `inert`). */
		get isInactiveSlide() {
			const ctx = getContext();
			return ctx.slide !== ctx.index;
		},

		/** True for the dot matching the current index. */
		get isActiveDot() {
			const ctx = getContext();
			return ctx.dot === ctx.index;
		},
	},

	actions: {
		next() {
			const ctx = getContext();
			if ( ( ctx.count ?? 0 ) < 1 ) {
				return;
			}
			ctx.index = ( ( ctx.index ?? 0 ) + 1 ) % ctx.count;
		},

		prev() {
			const ctx = getContext();
			if ( ( ctx.count ?? 0 ) < 1 ) {
				return;
			}
			ctx.index = ( ( ctx.index ?? 0 ) - 1 + ctx.count ) % ctx.count;
		},

		goToDot() {
			const ctx = getContext();
			ctx.index = ctx.dot ?? 0;
		},

		/**
		 * The play/pause button: the only thing that changes the visitor's
		 * choice, apart from keyboard focus arriving and reduced motion.
		 * Pressing Play starts the slides at once, even under the pointer.
		 *
		 * Hover and focus used to set `isPlaying` too, so the button already
		 * said "Play" when the visitor reached it, and the press meant to pause
		 * the slides started them (#176).
		 */
		togglePlay() {
			const ctx = getContext();
			ctx.isPlaying = ! ctx.isPlaying;
			if ( ctx.isPlaying ) {
				ctx.hovered = false;
			}
		},

		/** The pointer over the block holds the slides; the choice stays. */
		pointerEnter() {
			getContext().hovered = true;
		},

		pointerLeave() {
			getContext().hovered = false;
		},

		/**
		 * Keyboard focus arriving from outside the block stops the slides
		 * until the visitor presses Play, as the ARIA carousel pattern asks.
		 * Focus from a click or a tap doesn't count: the pointer already
		 * holds the slides, and the click itself is the visitor's choice.
		 *
		 * @param {FocusEvent} event The focusin event.
		 */
		focusEnter( event ) {
			const { ref } = getElement();
			if (
				event?.relatedTarget &&
				ref?.contains( event.relatedTarget )
			) {
				return;
			}
			if ( event?.target?.matches?.( ':focus-visible' ) ) {
				getContext().isPlaying = false;
			}
		},
	},

	callbacks: {
		/**
		 * With reduced motion the slides don't start by themselves: the
		 * button says Play, and pressing it starts them. The server can't see
		 * the preference, so this runs once the script loads.
		 */
		startPausedForReducedMotion() {
			if ( prefersReducedMotion() ) {
				getContext().isPlaying = false;
			}
		},

		/**
		 * Start/stop the autoplay interval. Re-runs when isPlaying, hovered (or
		 * the config) changes — not on every index tick, since the index is read
		 * only inside the interval callback, not synchronously here.
		 */
		autoplay() {
			const ctx = getContext();
			const { ref } = getElement();

			const existing = timers.get( ref );
			if ( existing ) {
				clearInterval( existing );
				timers.delete( ref );
			}

			if ( ctx.isPlaying && ! ctx.hovered && ( ctx.count ?? 0 ) > 1 ) {
				const id = setInterval( () => {
					ctx.index = ( ( ctx.index ?? 0 ) + 1 ) % ctx.count;
				}, ctx.config?.intervalMs || 5000 );
				timers.set( ref, id );
			}
		},
	},
} );

export { state };
