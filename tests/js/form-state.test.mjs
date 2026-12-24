/**
 * The forms' scripts work out what their server state does (#172).
 *
 * WordPress works out the forms' directives on the server from Form_State,
 * then the scripts' getters take over. Where they disagree, the page changes
 * by itself when the script runs. The cases are in
 * tests/fixtures/form-state.json, which tests/Unit/FormStateTest.php checks
 * the PHP against.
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

const { store, setScope } = await import( '@wordpress/interactivity' );
const { parseAmount, formatCurrency } = await import(
	'@shelterkit-donations/utils'
);
const { state } = await import( '../../assets/js/stores/donation-form.js' );
const { callbacks } = store( 'shelter-donations/donation-form' );
const { state: membership } = await import(
	'../../assets/js/stores/membership-form.js'
);
const { state: memorial } = await import(
	'../../assets/js/stores/memorial-form.js'
);
const { callbacks: memorialCallbacks, actions: memorialActions } = store(
	'shelter-donations/memorial-form'
);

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

/**
 * Put the Membership Form in this state, and the element in its context.
 *
 * @param {Object} form    The form's state.
 * @param {Object} context The element's context, besides the form's id.
 */
function givenMembership( form, context = {} ) {
	membership.forms.sm = form;
	setScope( { ...context, formId: 'sm' } );
}

/**
 * Put the Memorial Form in this state, and the element in its context.
 *
 * @param {Object} form    The form's state.
 * @param {Object} context The element's context, besides the form's id.
 */
function givenMemorial( form, context = {} ) {
	memorial.forms.st = form;
	setScope( { ...context, formId: 'st' } );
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

test( 'Add Membership turns on when Form_State::membership_can_proceed() says', () => {
	for ( const {
		case: name,
		form,
		context,
		canProceed,
	} of cases.membershipCanProceed ) {
		givenMembership( form, context );
		assert.equal( Boolean( membership.canProceed ), canProceed, name );
	}
} );

test( 'the summary shows the level Form_State::selected_tier() finds', () => {
	for ( const {
		case: name,
		form,
		name: level,
		price,
	} of cases.membershipTier ) {
		givenMembership( form, { tiers: cases.membershipTiers } );
		assert.equal( membership.selectedTierName, level, name );
		assert.equal( membership.displayPrice, formatCurrency( price ), name );
	}
} );

test( 'the family note shows when Form_State::is_family_tier() says', () => {
	for ( const { case: name, form, family } of cases.familyTier ) {
		givenMembership( form );
		assert.equal( Boolean( membership.isFamilyTier ), family, name );
	}
} );

test( 'a level shows chosen when Form_State::is_tier_selected() says', () => {
	for ( const {
		case: name,
		form,
		tierSlug,
		selected,
	} of cases.tierSelected ) {
		givenMembership( form, { tierSlug } );
		assert.equal( Boolean( membership.isTierSelected ), selected, name );
	}
} );

test( 'the name field has the texts Form_State::donor_name_texts() gives', () => {
	for ( const type of [ 'business', 'individual' ] ) {
		givenMembership( {
			membershipType: type,
			selectedTier: '',
			donorName: '',
		} );
		const texts = cases.donorNameTexts[ type ];
		assert.equal( membership.donorNameLabel, texts.label, type );
		assert.equal(
			membership.donorNamePlaceholder,
			texts.placeholder,
			type
		);
		assert.equal( membership.donorNameHelp, texts.help, type );
	}
} );

test( 'the logo has no src until one is chosen', () => {
	givenMembership( { membershipType: 'business', logoPreview: '' } );
	assert.equal( membership.logoSrc, null );
	givenMembership( { membershipType: 'business', logoPreview: 'blob:logo' } );
	assert.equal( membership.logoSrc, 'blob:logo' );
} );

test( 'Add Memorial Gift turns on when Form_State::memorial_can_proceed() says', () => {
	for ( const {
		case: name,
		form,
		context,
		canProceed,
	} of cases.memorialCanProceed ) {
		givenMemorial( form, context );
		assert.equal( Boolean( memorial.canProceed ), canProceed, name );
		assert.equal(
			Boolean( memorialCallbacks.canProceed() ),
			canProceed,
			name
		);
	}
} );

test( 'the radios and the name label follow the form as Form_State::memorial() works them out', () => {
	for ( const { case: name, form, ...expected } of cases.memorialChoices ) {
		givenMemorial( form );
		for ( const [ key, value ] of Object.entries( expected ) ) {
			assert.equal( memorial[ key ], value, `${ name }: ${ key }` );
		}
		assert.equal(
			memorialCallbacks.getHonoreeLabel(),
			expected.honoreeLabel,
			name
		);
	}
} );

test( 'the summary reads as Form_State::dedication_summary() writes it', () => {
	for ( const { case: name, form, summary } of cases.dedicationSummary ) {
		givenMemorial( form );
		assert.equal( memorial.dedicationSummary, summary, name );
		assert.equal( memorialCallbacks.getDedicationSummary(), summary, name );
	}
} );

test( 'the tribute counts its characters as Form_State::tribute_char_count() does', () => {
	for ( const { case: name, message, count } of cases.tributeCharCount ) {
		givenMemorial( { tributeMessage: message } );
		assert.equal( memorial.tributeCharCount, count, name );
		assert.equal( memorialCallbacks.getTributeCharCount(), count, name );
	}
} );

test( "the family's fields hide when the family isn't to be told", () => {
	for ( const { case: name, form, hidden } of cases.familyHidden ) {
		givenMemorial( form );
		assert.equal( memorial.isFamilyHidden, hidden, name );
		assert.equal( memorialCallbacks.isFamilyHidden(), hidden, name );
	}
} );

test( 'a form with no state yet has the empty summary and a person to name', () => {
	setScope( { formId: 'none' } );
	assert.equal( memorial.dedicationSummary, '' );
	assert.equal( memorial.tributeCharCount, 0 );
	assert.equal( memorial.honoreeLabel, cases.memorialTexts.personName );
	assert.equal( memorial.isFamilyHidden, true );
	assert.equal( Boolean( memorial.canProceed ), false );
} );

/**
 * Run a store's generator action as the Interactivity API does, sending each
 * awaited value back in.
 *
 * @param {Object} generator The action's generator.
 */
async function run( generator ) {
	let step = generator.next();
	while ( ! step.done ) {
		step = generator.next( await step.value );
	}
}

// A Memorial Form set to start on In Honor Of and Pet, under Default Values.
const honorPet = {
	defaultAmount: 75,
	defaultDedicationType: 'honor',
	defaultHonoreeType: 'pet',
	minAmount: 10,
	maxAmount: 100000,
	productConfigured: true,
	ajaxUrl: '/wp-admin/admin-ajax.php',
	cartNonce: 'nonce',
};

// A gift ready to go into the cart.
const filledIn = () => ( {
	amount: 100,
	customAmount: '',
	isAnonymous: true,
	dedicationType: 'honor',
	honoreeType: 'pet',
	petSpecies: 'dog',
	honoreeName: 'Biscuit',
	tributeMessage: 'Good dog.',
	notifyFamily: false,
	familyName: '',
	familyEmail: '',
	familyAddress: '',
	sendCard: false,
	donorName: '',
	isProcessing: false,
	error: null,
	success: null,
	fieldErrors: {},
	showSuccess: false,
} );

test( "after a gift goes into the cart, the form goes back to the block's own defaults", async () => {
	const { fetch: realFetch, window: realWindow } = globalThis;
	// The page the store runs on: the cart refresh reads window.wp.
	globalThis.window = {};
	globalThis.fetch = async () => ( {
		json: async () => ( { success: true, data: { message: 'Added' } } ),
	} );
	try {
		for ( const [ name, context, expected ] of [
			[ 'In Honor Of a pet', honorPet, [ 'honor', 'pet', 75 ] ],
			[
				'no defaults in the context',
				{
					...honorPet,
					defaultDedicationType: undefined,
					defaultHonoreeType: undefined,
				},
				[ 'memory', 'person', 75 ],
			],
		] ) {
			givenMemorial( filledIn(), context );
			await run( memorialActions.submitToCart() );
			const form = memorial.forms.st;
			assert.equal(
				form.success,
				'Added',
				`${ name }: the gift went in`
			);
			assert.deepEqual(
				[ form.dedicationType, form.honoreeType, form.amount ],
				expected,
				name
			);
			assert.equal(
				form.honoreeName,
				'',
				`${ name }: cleared for the next gift`
			);
			assert.equal( form.isAnonymous, false, name );
		}
	} finally {
		globalThis.fetch = realFetch;
		globalThis.window = realWindow;
	}
} );

test( "Reset goes back to the block's own defaults", () => {
	givenMemorial( filledIn(), honorPet );
	memorialActions.reset();
	const form = memorial.forms.st;
	assert.deepEqual(
		[
			form.dedicationType,
			form.honoreeType,
			form.amount,
			form.honoreeName,
		],
		[ 'honor', 'pet', 75, '' ]
	);
} );

test( "a form with no state yet starts on the block's own defaults", () => {
	delete memorial.forms.fresh;
	setScope( { ...honorPet, formId: 'fresh' } );
	memorialActions.initForm();
	const form = memorial.forms.fresh;
	assert.deepEqual(
		[ form.dedicationType, form.honoreeType, form.amount ],
		[ 'honor', 'pet', 75 ]
	);
	assert.equal( memorial.isPetHonoree, true );
	assert.equal( memorial.isHonorDedication, true );
} );
