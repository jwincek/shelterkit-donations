/**
 * Business Slideshow's play/pause button, hover and focus (#176).
 *
 * The tests send the events a browser would to the actions render.php wires
 * them to, and re-run the autoplay watch after each one. The slides are
 * "moving" while the watch keeps an interval.
 */

/* global globalThis */

import { test, beforeEach, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import * as nodeModule from 'node:module';
import { resolve } from './hooks.mjs';

if ( typeof nodeModule.registerHooks === 'function' ) {
	nodeModule.registerHooks( { resolve } );
} else {
	nodeModule.register( './hooks.mjs', import.meta.url );
}

const intervals = new Map();
let nextInterval = 1;
globalThis.setInterval = ( callback, ms ) => {
	intervals.set( nextInterval, { callback, ms } );
	return nextInterval++;
};
globalThis.clearInterval = ( id ) => intervals.delete( id );

const interactivity = await import( '@wordpress/interactivity' );
await import( '../../blocks/business-slideshow/view.js' );
const { state, actions, callbacks } = interactivity.store(
	'shelter-donations/business-slideshow'
);

// The directives render.php gives the block and its play button.
const template = readFileSync(
	new URL( '../../blocks/business-slideshow/render.php', import.meta.url ),
	'utf8'
);
const wrapper = template.slice(
	template.indexOf( 'data-wp-interactive=' ),
	template.indexOf( 'class="sd-bs-viewport"' )
);
const button = template.slice( template.indexOf( 'class="sd-bs-play"' ) );
const handlers = {};
for ( const [ , event, name ] of wrapper.matchAll(
	/data-wp-on--([a-z]+)="actions\.([A-Za-z]+)"/g
) ) {
	handlers[ event ] = actions[ name ];
}
handlers.click =
	actions[ button.match( /data-wp-on--click="actions\.([A-Za-z]+)"/ )[ 1 ] ];
const inits = [
	...wrapper.matchAll(
		/data-wp-init(?:---[a-z0-9-]+)?="callbacks\.([A-Za-z]+)"/g
	),
].map( ( [ , name ] ) => callbacks[ name ] );

function slideshow( { autoplay = true } = {} ) {
	// render.php's $context, with three slides.
	const context = {
		index: 0,
		count: 3,
		isPlaying: autoplay,
		hovered: false,
		config: { intervalMs: 5000, autoplay },
	};
	const ref = { contains: ( node ) => node?.insideTheBlock === true };
	const run = ( fn, event ) => {
		interactivity.setScope( context, ref );
		fn?.( event );
		callbacks.autoplay();
	};
	inits.forEach( ( fn ) => run( fn ) );
	run( () => {} );
	return {
		context,
		send: ( event, detail ) => run( handlers[ event ], detail ),
		get label() {
			interactivity.setScope( context, ref );
			return state.playPauseLabel;
		},
		get moving() {
			return intervals.size > 0;
		},
		tick() {
			[ ...intervals.values() ].forEach( ( { callback } ) => callback() );
		},
	};
}

// Focus events as a browser sends them.
const keyboardFocusFromOutside = {
	target: { matches: ( selector ) => selector === ':focus-visible' },
	relatedTarget: null,
};
const keyboardFocusWithin = {
	target: { matches: ( selector ) => selector === ':focus-visible' },
	relatedTarget: { insideTheBlock: true },
};
const keyboardFocusLeaving = { target: {}, relatedTarget: null };
// Chromium and Firefox focus a button that's clicked or tapped.
const pointerFocus = { target: { matches: () => false }, relatedTarget: null };

// A click from outside: the pointer arrives, the button takes focus, click.
const clickPlayButton = ( show ) => {
	show.send( 'mouseenter' );
	show.send( 'focusin', pointerFocus );
	show.send( 'click' );
};

beforeEach( () => intervals.clear() );
afterEach( () => delete globalThis.window );

test( 'it loads playing, with the button labelled Pause', () => {
	const show = slideshow();
	assert.equal( show.moving, true );
	assert.equal( show.label, 'Pause' );
	show.tick();
	assert.equal( show.context.index, 1 );
} );

test( 'with autoplay off it loads paused, labelled Play', () => {
	const show = slideshow( { autoplay: false } );
	assert.equal( show.moving, false );
	assert.equal( show.label, 'Play' );
} );

test( 'the pointer holds the slides without changing the button', () => {
	const show = slideshow();
	show.send( 'mouseenter' );
	assert.equal( show.moving, false );
	assert.equal(
		show.label,
		'Pause',
		'it said Play, so the click meant to pause started the slides'
	);
	show.send( 'mouseleave' );
	assert.equal( show.moving, true );
} );

test( 'one click on Pause pauses, and it stays paused after the pointer leaves', () => {
	const show = slideshow();
	clickPlayButton( show );
	assert.equal( show.label, 'Play' );
	assert.equal( show.moving, false );
	show.send( 'mouseleave' );
	assert.equal( show.moving, false );
	assert.equal( show.label, 'Play' );
} );

test( 'a click on Play starts the slides at once, under the pointer', () => {
	const show = slideshow();
	clickPlayButton( show );
	show.send( 'click' );
	assert.equal( show.label, 'Pause' );
	assert.equal( show.moving, true );
	show.send( 'mouseleave' );
	show.send( 'mouseenter' );
	assert.equal( show.moving, false, 'the pointer arriving again holds them' );
} );

test( 'one tap on Pause pauses', () => {
	// A tap sends mouseenter before click; tapping elsewhere, mouseleave.
	const show = slideshow();
	clickPlayButton( show );
	assert.equal( show.label, 'Play' );
	show.send( 'mouseleave' );
	show.send( 'focusout', keyboardFocusLeaving );
	assert.equal( show.moving, false );
} );

test( 'keyboard focus arriving stops the slides until Play is pressed', () => {
	const show = slideshow();
	show.send( 'focusin', keyboardFocusFromOutside );
	assert.equal( show.moving, false );
	assert.equal(
		show.label,
		'Play',
		'the button says what pressing it will do'
	);

	show.send( 'focusout', keyboardFocusLeaving );
	assert.equal(
		show.moving,
		false,
		'leaving with Tab does not restart them'
	);

	show.send( 'focusin', keyboardFocusFromOutside );
	show.send( 'click' );
	assert.equal(
		show.moving,
		true,
		'Play starts them with focus still inside'
	);
	show.send( 'focusin', keyboardFocusWithin );
	assert.equal(
		show.moving,
		true,
		'Tab to the next button keeps them going'
	);
} );

test( 'a click focusing the button is not keyboard focus', () => {
	const show = slideshow();
	show.send( 'focusin', pointerFocus );
	assert.equal( show.label, 'Pause' );
} );

test( 'with reduced motion it loads paused, labelled Play, and Play starts it', () => {
	globalThis.window = { matchMedia: () => ( { matches: true } ) };
	const show = slideshow();
	assert.equal( show.moving, false );
	assert.equal( show.label, 'Play' );
	show.send( 'focusin', pointerFocus );
	show.send( 'click' );
	assert.equal( show.moving, true );
} );
