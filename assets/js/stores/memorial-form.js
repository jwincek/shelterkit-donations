/**
 * Memorial Form Store
 *
 * Handles memorial/tribute donation form state.
 * Dedicated form for In Memory Of / In Honor Of gifts.
 *
 * @since 2.0.0
 */

import { store, getContext } from '@wordpress/interactivity';
import {
	parseAmount,
	__,
	sanitizeText,
	isValidEmail,
} from '@shelterkit-donations/utils';
import {
	submitToCart,
	registerAmountActions,
	registerAmountCallbacks,
	registerFieldErrorCallbacks,
	validateAmount,
	createBaseFormData,
} from '@shelterkit-donations/form-base';

const NAMESPACE = 'shelter-donations/memorial-form';

/**
 * The dedication and honoree a form starts on, and goes back to after a
 * gift: the block's Default Values, which the template puts in the form's
 * context (#181).
 *
 * @param {Object} ctx The form's context.
 * @return {{dedicationType: string, honoreeType: string}} The two choices.
 */
function startingChoices( ctx ) {
	return {
		dedicationType: ctx.defaultDedicationType || 'memory',
		honoreeType: ctx.defaultHonoreeType || 'person',
	};
}

const { state, actions } = store( NAMESPACE, {
	state: {
		forms: {},

		// Derived state for the conditions a directive negates: WordPress 7.2
		// stopped calling a negated function (`!callbacks.x` is undefined), so
		// every hidden section showed and no submit button disabled. The
		// callbacks of the same names return these.
		get canProceed() {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( ! form || form.isProcessing ) {
				return false;
			}

			const amount = form.amount || parseAmount( form.customAmount );
			const hasHonoree = form.honoreeName.trim().length > 0;
			const familyValid =
				! form.notifyFamily || form.familyName.trim().length > 0;

			return (
				amount >= ( ctx.minAmount || 1 ) &&
				hasHonoree &&
				familyValid &&
				ctx.productConfigured
			);
		},

		/**
		 * This form's state, for directives.
		 *
		 * A directive path is split on "." only, so the old
		 * `state.forms['<form id>'].x` never resolved: success and error
		 * messages, field values and the processing state never reached the
		 * page (#20). Reading the id from the element's context gives the same
		 * per-form state through a path the runtime can follow. Undefined until
		 * initForm has run, which renders as the empty state.
		 */
		get form() {
			return state.forms[ getContext().formId ];
		},

		// The runtime evaluates no expressions, so each radio binds to a named
		// value rather than `state.form.dedicationType === 'memory'` (#20).
		get isMemoryDedication() {
			return 'memory' === state.form?.dedicationType;
		},

		get isHonorDedication() {
			return 'honor' === state.form?.dedicationType;
		},

		get isPersonHonoree() {
			return 'person' === state.form?.honoreeType;
		},

		get isPetHonoree() {
			return 'pet' === state.form?.honoreeType;
		},

		// State, not callbacks, so WordPress can work them out on the server:
		// it reads state and context only, and removed what the template
		// printed for these (#172). Form_State::memorial() is the server
		// version. The callbacks of the old names return these.
		get isFamilyHidden() {
			return ! state.form?.notifyFamily;
		},

		get honoreeLabel() {
			return 'pet' === state.form?.honoreeType
				? __( 'petName', "Pet's Name" )
				: __( 'personName', "Person's Name" );
		},

		get tributeCharCount() {
			return state.form?.tributeMessage?.length || 0;
		},

		get dedicationSummary() {
			const form = state.form;
			if ( ! form || ! form.honoreeName ) {
				return '';
			}

			const typeLabel =
				form.dedicationType === 'memory'
					? __( 'inMemoryOf', 'In Memory Of' )
					: __( 'inHonorOf', 'In Honor Of' );
			const honoreeLabel =
				form.honoreeType === 'pet' ? ` (${ __( 'pet', 'Pet' ) })` : '';

			return `${ typeLabel }: ${ form.honoreeName }${ honoreeLabel }`;
		},
	},

	actions: {
		initForm() {
			const ctx = getContext();
			const { formId, defaultAmount = 50 } = ctx;

			if ( ! state.forms[ formId ] ) {
				state.forms[ formId ] = {
					amount: defaultAmount,
					customAmount: '',
					isAnonymous: false,
					...startingChoices( ctx ),
					petSpecies: '',
					honoreeName: '',
					tributeMessage: '',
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
				};
			}
		},

		// Memorial-specific actions.
		setDedicationType( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.dedicationType = event.target.value;
			}
		},

		setHonoreeType( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.honoreeType = event.target.value;
			}
		},

		setPetSpecies( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.petSpecies = String( event.target.value || '' );
			}
		},

		setHonoreeName( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.honoreeName = sanitizeText( event.target.value ).substring(
					0,
					100
				);
				form.error = null;
			}
		},

		setTributeMessage( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.tributeMessage = sanitizeText(
					event.target.value
				).substring( 0, 500 );
			}
		},

		// Family notification actions.
		toggleNotifyFamily() {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.notifyFamily = ! form.notifyFamily;
			}
		},

		setFamilyName( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.familyName = sanitizeText( event.target.value ).substring(
					0,
					100
				);
			}
		},

		setFamilyEmail( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.familyEmail = event.target.value.trim();
			}
		},

		setFamilyAddress( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.familyAddress = sanitizeText(
					event.target.value
				).substring( 0, 500 );
			}
		},

		toggleSendCard() {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.sendCard = ! form.sendCard;
			}
		},

		setDonorName( event ) {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				form.donorName = sanitizeText( event.target.value ).substring(
					0,
					200
				);
			}
		},

		*submitToCart() {
			yield* submitToCart(
				state,
				( form, ctx ) => {
					const fieldErrors = {};
					const amount =
						form.amount || parseAmount( form.customAmount );
					const amountErr = validateAmount( amount, ctx );
					if ( amountErr ) {
						fieldErrors.amount = amountErr;
					}

					if ( ! form.honoreeName.trim() ) {
						fieldErrors.honoree = __(
							'errorHonoreeName',
							'Please enter the name of who this gift honors.'
						);
					}
					if ( form.notifyFamily && ! form.familyName.trim() ) {
						fieldErrors.familyName = __(
							'errorFamilyName',
							'Please enter the family contact name.'
						);
					}
					if (
						form.notifyFamily &&
						form.familyEmail &&
						! isValidEmail( form.familyEmail )
					) {
						fieldErrors.familyEmail = __(
							'errorInvalidEmail',
							'Please enter a valid email address.'
						);
					}

					if ( Object.keys( fieldErrors ).length ) {
						const firstError = Object.values( fieldErrors )[ 0 ];
						return { error: firstError, fieldErrors };
					}
					return null;
				},
				( form, ctx, config ) => {
					const amount =
						form.amount || parseAmount( form.customAmount );
					const formData = createBaseFormData( 'memorial', config );
					formData.append( 'amount', amount );

					if ( form.isAnonymous ) {
						formData.append( 'is_anonymous', '1' );
					}
					if ( form.donorName ) {
						formData.append( 'donor_name', form.donorName );
					}

					formData.append( 'dedication_enabled', '1' );
					formData.append( 'dedication_type', form.dedicationType );
					formData.append( 'honoree_name', form.honoreeName );
					formData.append( 'honoree_type', form.honoreeType );
					// The species for a pet (#57). It used to be a checkout field,
					// which the block checkout never shows.
					if ( 'pet' === form.honoreeType && form.petSpecies ) {
						formData.append( 'pet_species', form.petSpecies );
					}

					if ( form.tributeMessage ) {
						formData.append(
							'tribute_message',
							form.tributeMessage
						);
					}

					if ( form.notifyFamily ) {
						// POST keys match the skdon_memorial entity's flat
						// notify_family_* fields (closes the audit-CC-2
						// cart/entity meta-key divergence).
						formData.append( 'notify_family_enabled', '1' );
						formData.append(
							'notify_family_name',
							form.familyName
						);
						if ( form.familyEmail ) {
							formData.append(
								'notify_family_email',
								form.familyEmail
							);
						}
						if ( form.familyAddress ) {
							formData.append(
								'notify_family_address',
								form.familyAddress
							);
						}
						if ( form.sendCard ) {
							formData.append( 'notify_family_send_card', '1' );
						}
					}
					return formData;
				},
				( form, ctx ) => {
					Object.assign( form, {
						amount: ctx.defaultAmount || 50,
						customAmount: '',
						isAnonymous: false,
						...startingChoices( ctx ),
						petSpecies: '',
						honoreeName: '',
						tributeMessage: '',
						notifyFamily: false,
						familyName: '',
						familyEmail: '',
						familyAddress: '',
						sendCard: false,
					} );
				}
			);
		},

		reset() {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			if ( form ) {
				Object.assign( form, {
					amount: ctx.defaultAmount || 50,
					customAmount: '',
					isAnonymous: false,
					...startingChoices( ctx ),
					petSpecies: '',
					honoreeName: '',
					tributeMessage: '',
					notifyFamily: false,
					familyName: '',
					familyEmail: '',
					familyAddress: '',
					sendCard: false,
					donorName: '',
					error: null,
					success: null,
					fieldErrors: {},
					showSuccess: false,
					isProcessing: false,
				} );
			}
		},
	},

	callbacks: {
		canProceed() {
			return state.canProceed;
		},

		isFamilyHidden() {
			return state.isFamilyHidden;
		},

		getHonoreeLabel() {
			return state.honoreeLabel;
		},

		getTributeCharCount() {
			return state.tributeCharCount;
		},

		getDedicationSummary() {
			return state.dedicationSummary;
		},

		getDedicationTypeLabel() {
			const ctx = getContext();
			const form = state.forms[ ctx.formId ];
			return form?.dedicationType === 'memory'
				? __( 'inMemoryOf', 'In Memory Of' )
				: __( 'inHonorOf', 'In Honor Of' );
		},
	},
} );

// Merge shared amount actions/callbacks + toggleAnonymous.
registerAmountActions( NAMESPACE, state );
registerAmountCallbacks( NAMESPACE, state );
registerFieldErrorCallbacks( NAMESPACE, state );

export { state, actions };
