/**
 * A stand-in for @wordpress/interactivity: enough for a block's store to
 * load, with the scope its getters and actions read set by the test.
 */

const stores = new Map();
let scope = { context: {}, ref: null };

export function store( namespace, definition = {} ) {
	const current = stores.get( namespace ) ?? {};
	// Copied by descriptor, so state's getters stay getters.
	for ( const [ key, value ] of Object.entries( definition ) ) {
		current[ key ] ??= {};
		Object.defineProperties(
			current[ key ],
			Object.getOwnPropertyDescriptors( value )
		);
	}
	stores.set( namespace, current );
	return current;
}

export function setScope( context, ref = null ) {
	scope = { context, ref };
}

export const getContext = () => scope.context;

// No configuration: the shared utils' __() returns the English text.
export const getConfig = () => ( {} );

export const getElement = () => ( { ref: scope.ref } );

// The event handlers the tests call need no synchronous event here.
export const withSyncEvent = ( handler ) => handler;

// Lets the page update between steps. A test can say what that update does.
let pageUpdate = () => {};
export const setPageUpdate = ( update ) => ( pageUpdate = update );
export const splitTask = () => Promise.resolve( pageUpdate() );
