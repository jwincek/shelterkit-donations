/**
 * The Memorial Wall's script works out what its server state does (#172).
 *
 * WordPress works out the wall's count, controls and pagination on the
 * server from Memorial_Wall_State, then the script's getters take over.
 * Where they disagree, the wall changes by itself when the script runs. The
 * cases are in tests/fixtures/memorial-wall-state.json, which
 * tests/integration/MemorialWallStateTest.php checks the PHP against.
 */

/* global globalThis */

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import * as nodeModule from 'node:module';
import { resolve } from './hooks.mjs';

if ( typeof nodeModule.registerHooks === 'function' ) {
	nodeModule.registerHooks( { resolve } );
} else {
	nodeModule.register( './hooks.mjs', import.meta.url );
}

// The store builds its links from the browser's address, and listens for
// Back and Forward when it loads.
const origin = 'https://example.org';
globalThis.window = {
	location: { href: `${ origin }/`, origin },
	addEventListener() {},
	history: { pushState() {} },
};

const { store, setScope } = await import( '@wordpress/interactivity' );
await import( '../../assets/js/stores/memorials.js' );
const { state } = store( 'shelter-donations/memorials' );

const cases = JSON.parse(
	readFileSync(
		new URL( '../fixtures/memorial-wall-state.json', import.meta.url )
	)
);

for ( const { case: name, context, active } of cases.hasActiveFilters ) {
	test( `hasActiveFilters: ${ name }`, () => {
		setScope( context );
		assert.equal( state.hasActiveFilters, active );
	} );
}

for ( const { case: name, context, empty } of cases.isEmpty ) {
	test( `isEmpty: ${ name }`, () => {
		setScope( context );
		assert.equal( state.isEmpty, empty );
	} );
}

for ( const {
	case: name,
	context,
	hasPrev,
	hasNext,
	showPagedPagination,
} of cases.pages ) {
	test( `pages: ${ name }`, () => {
		setScope( context );
		assert.equal( state.hasPrev, hasPrev, 'hasPrev' );
		assert.equal( state.hasNext, hasNext, 'hasNext' );
		assert.equal( state.hasMore, hasNext, 'hasMore' );
		assert.equal(
			state.showPagedPagination,
			showPagedPagination,
			'showPagedPagination'
		);
	} );
}

for ( const [ kind, getter ] of [
	[ 'resultsText', 'resultsText' ],
	[ 'paginationInfo', 'paginationInfo' ],
	[ 'pagedInfo', 'pagedInfo' ],
] ) {
	for ( const { case: name, context, text } of cases[ kind ] ) {
		test( `${ kind }: ${ name }`, () => {
			setScope( context );
			assert.equal( state[ getter ], text );
		} );
	}
}

/**
 * An address's path and its query parameters, decoded, in order.
 *
 * @param {string} address The address.
 * @return {{path: string, pairs: string[][]}} Its path and parameters.
 */
function parts( address ) {
	const url = new URL( address, origin );
	return { path: url.pathname, pairs: [ ...url.searchParams.entries() ] };
}

for ( const { case: name, context, prev, next } of cases.pageUrls ) {
	test( `pageUrls: ${ name }`, () => {
		window.location.href = origin + context.config.baseUrl;
		setScope( context );
		const { path } = parts( context.config.baseUrl );
		for ( const [ which, expected, address ] of [
			[ 'prev', prev, state.prevPageUrl ],
			[ 'next', next, state.nextPageUrl ],
		] ) {
			if ( null === expected ) {
				assert.equal( address, '', `${ which }: none` );
				continue;
			}
			assert.deepEqual(
				parts( address ),
				{ path, pairs: expected },
				which
			);
		}
	} );
}
