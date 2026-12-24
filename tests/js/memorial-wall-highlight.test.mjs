/**
 * The Memorial Wall highlights a search without changing the text (#184).
 *
 * callbacks.applyHighlights escaped each name to HTML, then matched the
 * search against the escaped text, so a search for "&" (or "amp", "lt",
 * "gt") matched inside the escaping: "Rosie & Max" showed as
 * "Rosie &amp; Max". It now builds text nodes and marks from the plain
 * text. The stand-in elements below read innerHTML as a browser does, for
 * the markup the old code wrote, so these tests fail against it.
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
globalThis.window = {
	location: { href: `${ origin }/`, origin },
	addEventListener() {},
	history: { pushState() {} },
};
// The callback waits a frame for data-wp-text; here there's nothing to wait for.
globalThis.requestAnimationFrame = ( callback ) => callback();

const { store, setScope } = await import( '@wordpress/interactivity' );
await import( '../../assets/js/stores/memorials.js' );
const { callbacks } = store( 'shelter-donations/memorials' );

class TextNode {
	constructor( data ) {
		this.nodeType = 3;
		this.data = data;
	}

	get textContent() {
		return this.data;
	}
}

const decode = ( html ) =>
	html
		.replace( /&lt;/g, '<' )
		.replace( /&gt;/g, '>' )
		.replace( /&amp;/g, '&' );

class Element {
	constructor( tag ) {
		this.nodeType = 1;
		this.tagName = tag.toUpperCase();
		this.className = '';
		this.childNodes = [];
		this.ownerDocument = doc;
	}

	get textContent() {
		return this.childNodes.map( ( node ) => node.textContent ).join( '' );
	}

	set textContent( value ) {
		this.childNodes = value ? [ new TextNode( String( value ) ) ] : [];
	}

	// As a browser reads the markup the old code wrote: text, and marks.
	set innerHTML( html ) {
		this.childNodes = [];
		for ( const [ , cls, marked, text ] of html.matchAll(
			/<mark class="([^"]*)">([\s\S]*?)<\/mark>|([^<]+)/g
		) ) {
			if ( undefined !== text ) {
				this.childNodes.push( new TextNode( decode( text ) ) );
				continue;
			}
			const mark = new Element( 'mark' );
			mark.className = cls;
			mark.textContent = decode( marked );
			this.childNodes.push( mark );
		}
	}

	replaceChildren( ...nodes ) {
		this.childNodes = nodes;
	}

	querySelectorAll( selector ) {
		assert.equal( selector, 'mark.sd-search-highlight' );
		return this.marks();
	}

	marks() {
		return this.childNodes.filter(
			( node ) =>
				'MARK' === node.tagName &&
				node.className.split( ' ' ).includes( 'sd-search-highlight' )
		);
	}
}

const doc = {
	createTextNode: ( data ) => new TextNode( data ),
	createElement: ( tag ) => new Element( tag ),
};

/**
 * Highlights a search in one card's name, and returns the name's element.
 *
 * @param {string}       name   The honoree's name.
 * @param {string}       search The search.
 * @param {Element|null} el     A name already on the page, to highlight again.
 */
function highlight( name, search, el = null ) {
	if ( ! el ) {
		el = new Element( 'h3' );
		el.textContent = name;
	}
	const grid = {
		querySelectorAll( selector ) {
			assert.equal(
				selector,
				'.sd-memorial-name, .sd-memorial-tribute, .sd-donor span'
			);
			return [ el ];
		},
	};
	setScope( { filters: { search }, items: [] }, grid );
	callbacks.applyHighlights();
	return el;
}

const marked = ( el ) => el.marks().map( ( mark ) => mark.textContent );

for ( const [ name, search, marks ] of [
	[ 'Rosie & Max', '&', [ '&' ] ],
	[ 'Champ & Co', 'amp', [ 'amp' ] ],
	[ 'Max <3 & Bella >_<', '<', [ '<', '<' ] ],
	[ 'Tom & Jerry', 'gt', [] ],
	[ 'Biscuit', 'bis', [ 'Bis' ] ],
	[ 'Anna and Hannah', 'ANNA', [ 'Anna', 'anna' ] ],
] ) {
	test( `a search for "${ search }" marks it in "${ name }" and leaves the text alone`, () => {
		const el = highlight( name, search );

		assert.equal( el.textContent, name );
		assert.deepEqual( marked( el ), marks );
	} );
}

test( 'a new search moves the marks', () => {
	const el = highlight( 'Rosie & Max', 'Rosie' );
	highlight( 'Rosie & Max', '& M', el );

	assert.equal( el.textContent, 'Rosie & Max' );
	assert.deepEqual( marked( el ), [ '& M' ] );
} );

test( 'clearing the search removes the marks', () => {
	const el = highlight( 'Rosie & Max', '&' );
	highlight( 'Rosie & Max', '', el );

	assert.equal( el.textContent, 'Rosie & Max' );
	assert.deepEqual( marked( el ), [] );
} );
