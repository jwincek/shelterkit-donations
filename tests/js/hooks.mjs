/**
 * Module hooks for the JavaScript tests: the blocks' scripts import modules
 * by name, which only the page's import map resolves. Here WordPress's
 * resolve to stand-ins, the plugin's shared modules to their files, as
 * script_modules() in includes/blocks/script-modules.php registers them, and
 * the scripts load as modules.
 */

const stubs = {
	'@wordpress/interactivity': new URL(
		'./stubs/interactivity.mjs',
		import.meta.url
	).href,
	'@shelterkit-donations/utils': new URL(
		'../../assets/js/stores/utils.js',
		import.meta.url
	).href,
	'@shelterkit-donations/form-base': new URL(
		'../../assets/js/stores/form-base.js',
		import.meta.url
	).href,
};

const root = new URL( '../../', import.meta.url ).href;

const asModule = ( resolved ) =>
	resolved.url.startsWith( root ) && resolved.url.endsWith( '.js' )
		? { ...resolved, format: 'module' }
		: resolved;

// Synchronous for module.registerHooks() (Node 22.15 and later), and still
// usable by module.register() on older Node, whose next() returns a promise.
export function resolve( specifier, context, next ) {
	if ( stubs[ specifier ] ) {
		return {
			url: stubs[ specifier ],
			format: 'module',
			shortCircuit: true,
		};
	}
	const resolved = next( specifier, context );
	return typeof resolved?.then === 'function'
		? resolved.then( asModule )
		: asModule( resolved );
}
