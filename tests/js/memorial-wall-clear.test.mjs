/**
 * The Memorial Wall's Clear controls clear the wall in place (#183).
 *
 * The empty message's Clear Filters is a link, so visitors without
 * JavaScript get the unfiltered wall; with it, actions.clearFilters stops
 * the link loading a new page and fetches the wall itself. Both Clear
 * controls hide once nothing is filtered, so keyboard focus goes to the
 * search box once the results are in. The template's side is in
 * tests/integration/MemorialWallEmptyStateTest.php.
 */

/* global globalThis */

import { test } from 'node:test';
import assert from 'node:assert/strict';
import * as nodeModule from 'node:module';
import { resolve } from './hooks.mjs';

if ( typeof nodeModule.registerHooks === 'function' ) {
	nodeModule.registerHooks( { resolve } );
} else {
	nodeModule.register( './hooks.mjs', import.meta.url );
}

const origin = 'https://example.org';
const visited = [];
globalThis.window = {
	location: {
		href: `${ origin }/memorials/?ref=newsletter&memorial-search=Nobody`,
		origin,
	},
	addEventListener() {},
	history: { pushState: ( data, title, url ) => visited.push( url ) },
};
// fetchAndRender scrolls the wall into view once results are in.
globalThis.document = { querySelector: () => null };

const { store, setScope, setPageUpdate } = await import(
	'@wordpress/interactivity'
);
await import( '../../assets/js/stores/memorials.js' );
const { actions } = store( 'shelter-donations/memorials' );

const events = [];
const requests = [];
globalThis.fetch = async ( url ) => {
	requests.push( String( url ) );
	events.push( 'results' );
	return {
		ok: true,
		status: 200,
		json: async () => ( {
			items: [ { id: 7, honoree_name: 'Biscuit' } ],
			total: 1,
			total_pages: 1,
			page: 1,
		} ),
	};
};

/**
 * Runs an action's generator, resolving what it yields, as WordPress does.
 *
 * @param {Object} generator The action's generator.
 */
async function run( generator ) {
	let step = generator.next();
	while ( ! step.done ) {
		step = generator.next( await step.value );
	}
}

/**
 * A wall filtered down to nothing, and one of its Clear controls.
 *
 * @param {Object}  options
 * @param {boolean} options.focused   Whether the control has keyboard focus.
 * @param {boolean} options.searchBox Whether the wall shows its search box.
 */
function wall( { focused = true, searchBox = true } = {} ) {
	const field = ( name ) => ( {
		name,
		value: 'Nobody',
		focused: false,
		focus() {
			this.focused = true;
			events.push( `focus ${ name }` );
		},
	} );
	const input = searchBox ? field( 'search' ) : null;
	const select = field( 'type' );
	const region = {
		querySelector: ( selector ) =>
			( selector.includes( '.sd-search-input' ) && input ) ||
			( selector.includes( '.sd-filter-select' ) ? select : null ),
	};
	const doc = { activeElement: null };
	const control = {
		ownerDocument: doc,
		closest: ( selector ) =>
			'[data-wp-router-region]' === selector ? region : null,
	};
	doc.activeElement = focused ? control : null;
	const context = {
		archiveId: 'sd-wall',
		config: { perPage: 12, restRoot: '/wp-json/' },
		filters: {
			type: 'pet',
			dedication: 'honor',
			year: '2025',
			search: 'Nobody',
		},
		page: 2,
		items: [],
		total: 0,
		totalPages: 0,
		isLoading: false,
	};
	let prevented = false;
	const event = {
		preventDefault() {
			prevented = true;
		},
	};
	return {
		context,
		control,
		event,
		input,
		select,
		prevented: () => prevented,
	};
}

test( 'Clear Filters clears the wall in place instead of loading the link', async () => {
	requests.length = 0;
	visited.length = 0;
	const { context, control, event, input, prevented } = wall();
	setScope( context, control );

	await run( actions.clearFilters( event ) );

	assert.equal( prevented(), true, 'the link would load a new page' );
	assert.deepEqual( context.filters, {
		type: 'all',
		dedication: 'all',
		year: '',
		search: '',
	} );
	assert.equal( context.page, 1 );
	assert.equal( input.value, '' );
	assert.equal( requests.length, 1 );
	assert.doesNotMatch(
		requests[ 0 ],
		/input%5B(search|type|dedication|year)%5D/
	);
	assert.deepEqual( context.items, [ { id: 7, honoree_name: 'Biscuit' } ] );
	assert.equal( context.isLoading, false );
	assert.deepEqual( visited, [ `${ origin }/memorials/?ref=newsletter` ] );
} );

test( 'focus goes to the search box once the results are in', async () => {
	events.length = 0;
	const { context, control, event, input } = wall();
	setScope( context, control );
	setPageUpdate( () => events.push( 'page update' ) );

	await run( actions.clearFilters( event ) );
	setPageUpdate( () => {} );

	assert.equal( input.focused, true );
	// The wall disables the search box while it loads, and WordPress
	// enables it again only once the page updates after the results.
	assert.deepEqual( events, [ 'results', 'page update', 'focus search' ] );
} );

test( 'without a search box, focus goes to the first filter', async () => {
	const { context, control, event, select } = wall( { searchBox: false } );
	setScope( context, control );

	await run( actions.clearFilters( event ) );

	assert.equal( select.focused, true );
} );

test( 'focus stays put when the control did not have it', async () => {
	// Safari doesn't focus a link or button on click.
	const { context, control, event, input, select } = wall( {
		focused: false,
	} );
	setScope( context, control );

	await run( actions.clearFilters( event ) );

	assert.equal( input.focused, false );
	assert.equal( select.focused, false );
} );
