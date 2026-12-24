/**
 * Contribution Tabs' script shows the tab its server state does (#172).
 *
 * WordPress works out the tabs' and panels' directives on the server from
 * Contribution_Tabs_State, then the script's getter takes over. Where they
 * disagree, the tabs switch by themselves when the script runs. The cases
 * are in tests/fixtures/contribution-tabs-state.json, which
 * tests/Unit/ContributionTabsStateTest.php checks the PHP against.
 */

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

const { store, setScope } = await import( '@wordpress/interactivity' );
await import( '../../blocks/contribution-tabs/view.js' );
const { state, actions, callbacks } = store(
	'shelter-donations/contribution-tabs'
);

const cases = JSON.parse(
	readFileSync(
		new URL( '../fixtures/contribution-tabs-state.json', import.meta.url )
	)
);

for ( const {
	case: name,
	state: given,
	context,
	active,
} of cases.isActiveTab ) {
	test( `isActiveTab: ${ name }`, () => {
		state.tabs = given.tabs;
		setScope( context );
		assert.equal( state.isActiveTab, active );
		assert.equal( callbacks.isActiveTab(), active, 'the callback agrees' );
	} );
}

test( 'choosing a tab makes it, and only it, the chosen one', () => {
	state.tabs = { 'sd-tabs-1': { activeTab: 0 } };
	setScope( { blockId: 'sd-tabs-1', tabIndex: 2 } );
	actions.selectTab();
	assert.equal( state.isActiveTab, true );
	setScope( { blockId: 'sd-tabs-1', tabIndex: 0 } );
	assert.equal( state.isActiveTab, false );
} );
