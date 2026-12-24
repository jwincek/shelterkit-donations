/**
 * The donation form's script works out what its server state does (#172).
 *
 * WordPress works out the form's directives on the server from Form_State,
 * then the script's getters take over. Where they disagree, the page changes
 * by itself when the script runs. The cases are in
 * tests/fixtures/form-state.json, which tests/Unit/FormStateTest.php checks
 * the PHP against.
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
const { parseAmount, formatCurrency } = await import(
	'@shelterkit-donations/utils'
);
const { state } = await import( '../../assets/js/stores/donation-form.js' );
const { callbacks } = store( 'shelter-donations/donation-form' );

const cases = JSON.parse(
	readFileSync( new URL( '../fixtures/form-state.json', import.meta.url ) )
);

/**
 * Put the form in this state, and the element in its context.
 *
 * @param {Object} form    The form's state.
 * @param {Object} context The element's context, besides the form's id.
 */
function given( form, context = {} ) {
	state.forms.sd = form;
	setScope( { ...context, formId: 'sd' } );
}

test( 'a typed amount reads as Form_State::parse_amount() reads it', () => {
	for ( const { case: name, typed, amount } of cases.parseAmount ) {
		assert.equal( parseAmount( typed ), amount, name );
	}
} );

test( 'the gift, and its summary, are what Form_State::amount() works out', () => {
	for ( const { case: name, form, amount } of cases.amount ) {
		given( form );
		assert.equal( callbacks.getEffectiveAmount(), amount, name );
		assert.equal( state.displayAmount, formatCurrency( amount ), name );
	}
} );

test( 'Add to Cart turns on when Form_State::amount_can_proceed() says', () => {
	for ( const {
		case: name,
		amount,
		context,
		canProceed,
	} of cases.canProceed ) {
		given( { amount, customAmount: '' }, context );
		assert.equal( Boolean( state.canProceed ), canProceed, name );
	}
} );

test( 'Add to Cart stays off while the form is sending', () => {
	given(
		{ amount: 100, customAmount: '', isProcessing: true },
		{ minAmount: 1, productConfigured: true }
	);
	assert.equal( Boolean( state.canProceed ), false );
} );

test( 'a preset button shows chosen when Form_State::is_amount_selected() says', () => {
	for ( const {
		case: name,
		form,
		buttonAmount,
		selected,
	} of cases.isAmountSelected ) {
		given( form, { buttonAmount } );
		assert.equal( Boolean( state.isAmountSelected ), selected, name );
	}
} );
