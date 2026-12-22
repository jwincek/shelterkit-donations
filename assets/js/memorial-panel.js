/**
 * Memorial Document Setting Panels.  ⚠️ CURRENTLY UNUSED / PARKED.
 *
 * An alternative block-editor UX for creating/editing skdon_memorial:
 * three PluginDocumentSettingPanel components (Memorial Details,
 * Donation Info with donor quick-create, Family Notification) in the
 * editor sidebar, plus a pre-publish validation panel.
 *
 * This file is NOT enqueued. skdon_memorial intentionally ships with the
 * classic editor + manifest-driven meta boxes (Meta_Boxes) instead,
 * because that path is the single source of truth for field config and
 * avoids the maintenance costs that retired this panel:
 *
 *   1. It DUPLICATES field definitions that already live in
 *      config/manifests/skdon_memorial.php — the type/species option lists
 *      below are hardcoded and will silently diverge from Settings →
 *      Data. The meta-box renderer reads them from the manifest.
 *   2. It depends on wp.editPost.PluginDocumentSettingPanel, deprecated
 *      in WP 6.6 (moved to wp.editor) — a standing breakage risk.
 *   3. The block editor commits meta AFTER save_post, which forced a
 *      rest_after_insert_skdon_memorial companion in class-rest-controller
 *      to avoid title-syncing / firing the created-hook against stale
 *      meta. The classic path writes meta before save_post @ 20.
 *
 * To revive it: re-add "editor" to skdon_memorial supports in
 * config/post-types.json, enqueue this file in
 * includes/blocks/register-editor.php (with the skdon_memorial canvas-
 * hiding CSS), restore the use_block_editor_for_post() bypass in
 * Meta_Boxes::register_meta_boxes(), and restore the REST_REQUEST
 * deferral + rest_after_insert_skdon_memorial handler in
 * class-rest-controller.php. Also migrate the hardcoded option lists
 * below to read from window.shelterDonationsBlocks before shipping.
 *
 * No build step required — uses wp.createElement via IIFE.
 *
 * @since 2.1.0
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const useState = wp.element.useState;
	const useEffect = wp.element.useEffect;
	const registerPlugin = wp.plugins.registerPlugin;
	const PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
	const PluginPrePublishPanel = wp.editPost.PluginPrePublishPanel;
	const useEntityProp = wp.coreData.useEntityProp;
	const useSelect = wp.data.useSelect;
	const useDispatch = wp.data.useDispatch;
	const apiFetch = wp.apiFetch;
	const __ = wp.i18n.__;

	const TextControl = wp.components.TextControl;
	const TextareaControl = wp.components.TextareaControl;
	const SelectControl = wp.components.SelectControl;
	const ToggleControl = wp.components.ToggleControl;
	const ComboboxControl = wp.components.ComboboxControl;
	const Button = wp.components.Button;
	const Notice = wp.components.Notice;

	// ── Helper: read/write a single meta key ──

	function useMemorialMeta() {
		const entityProp = useEntityProp(
			'postType',
			'skdon_memorial',
			'meta'
		);
		const meta = entityProp[ 0 ];
		const setMeta = entityProp[ 1 ];

		return {
			meta,
			set( key, value ) {
				const update = {};
				update[ key ] = value;
				setMeta( update );
			},
		};
	}

	// ── Root component: post-type guard ──

	function MemorialPanels() {
		const postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );

		const editPost = useDispatch( 'core/edit-post' );

		// Auto-open the settings sidebar so editors see the panels immediately.
		useEffect(
			function () {
				if (
					postType === 'skdon_memorial' &&
					editPost.openGeneralSidebar
				) {
					editPost.openGeneralSidebar( 'edit-post/document' );
				}
			},
			[ postType, editPost ]
		);

		if ( postType !== 'skdon_memorial' ) {
			return null;
		}

		return el(
			Fragment,
			{},
			el( MemorialDetailsPanel ),
			el( DonationInfoPanel ),
			el( FamilyNotificationPanel ),
			el( PrePublishValidationPanel )
		);
	}

	// ── Panel 1: Memorial Details ──

	function MemorialDetailsPanel() {
		const m = useMemorialMeta();

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'sd-memorial-details',
				title: __( 'Memorial Details', 'shelterkit-donations' ),
			},
			el( TextControl, {
				label: __( 'Honoree Name', 'shelterkit-donations' ),
				value: m.meta._skdon_honoree_name || '',
				onChange( v ) {
					m.set( '_skdon_honoree_name', v );
				},
				help: __(
					'Also used as the post title.',
					'shelterkit-donations'
				),
				__nextHasNoMarginBottom: true,
			} ),
			// Two orthogonal axes, mirroring the customer-facing
			// memorial-form: dedication (the occasion) + honoree type
			// (the subject). The old single "Type" select conflated them.
			el( SelectControl, {
				label: __( 'Dedication', 'shelterkit-donations' ),
				value: m.meta._skdon_dedication_type || 'memory',
				options: [
					{
						value: 'memory',
						label: __( 'In Memory Of', 'shelterkit-donations' ),
					},
					{
						value: 'honor',
						label: __( 'In Honor Of', 'shelterkit-donations' ),
					},
				],
				onChange( v ) {
					m.set( '_skdon_dedication_type', v );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( SelectControl, {
				label: __( 'Honoree Type', 'shelterkit-donations' ),
				value: m.meta._skdon_memorial_type || 'person',
				options: [
					{
						value: 'person',
						label: __( 'Person', 'shelterkit-donations' ),
					},
					{
						value: 'pet',
						label: __( 'Pet', 'shelterkit-donations' ),
					},
				],
				onChange( v ) {
					m.set( '_skdon_memorial_type', v );
				},
				__nextHasNoMarginBottom: true,
			} ),
			m.meta._skdon_memorial_type === 'pet' &&
				el( SelectControl, {
					label: __( 'Pet Species', 'shelterkit-donations' ),
					value: m.meta._skdon_pet_species || '',
					options: [
						{
							value: '',
							label: __( '— Select —', 'shelterkit-donations' ),
						},
						{
							value: 'dog',
							label: __( 'Dog', 'shelterkit-donations' ),
						},
						{
							value: 'cat',
							label: __( 'Cat', 'shelterkit-donations' ),
						},
						{
							value: 'bird',
							label: __( 'Bird', 'shelterkit-donations' ),
						},
						{
							value: 'horse',
							label: __( 'Horse', 'shelterkit-donations' ),
						},
						{
							value: 'rabbit',
							label: __( 'Rabbit', 'shelterkit-donations' ),
						},
						{
							value: 'other',
							label: __( 'Other', 'shelterkit-donations' ),
						},
					],
					onChange( v ) {
						m.set( '_skdon_pet_species', v );
					},
					__nextHasNoMarginBottom: true,
				} ),
			el( TextareaControl, {
				label: __( 'Tribute Message', 'shelterkit-donations' ),
				value: m.meta._skdon_tribute_message || '',
				onChange( v ) {
					m.set( '_skdon_tribute_message', v );
				},
				rows: 6,
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	// ── Panel 2: Donation Info (with donor quick-create) ──

	function DonationInfoPanel() {
		const m = useMemorialMeta();

		// Donor search state.
		const donorOptionsState = useState( [] );
		const donorOptions = donorOptionsState[ 0 ];
		const setDonorOptions = donorOptionsState[ 1 ];

		const selectedLabelState = useState( '' );
		const selectedLabel = selectedLabelState[ 0 ];
		const setSelectedLabel = selectedLabelState[ 1 ];

		// Quick-create state.
		const showQCState = useState( false );
		const showQC = showQCState[ 0 ];
		const setShowQC = showQCState[ 1 ];

		const qcNameState = useState( '' );
		const qcName = qcNameState[ 0 ];
		const setQcName = qcNameState[ 1 ];

		const qcSavingState = useState( false );
		const qcSaving = qcSavingState[ 0 ];
		const setQcSaving = qcSavingState[ 1 ];

		const qcNoticeState = useState( null );
		const qcNotice = qcNoticeState[ 0 ];
		const setQcNotice = qcNoticeState[ 1 ];

		// Load initial donor name when editing an existing memorial.
		useEffect( function () {
			const donorId = m.meta._skdon_donor_id;
			if ( donorId && ! selectedLabel ) {
				apiFetch( { path: '/wp/v2/skdon_donor/' + donorId } )
					.then( function ( donor ) {
						const name = donor.title.rendered;
						setSelectedLabel( name );
						setDonorOptions( [
							{ value: String( donorId ), label: name },
						] );
					} )
					.catch( function () {
						// Donor may have been deleted.
						setSelectedLabel(
							__( '(unknown donor)', 'shelterkit-donations' )
						);
					} );
			}
			// Runs once, when the panel opens: later changes come from the picker.
			// eslint-disable-next-line react-hooks/exhaustive-deps
		}, [] );

		// Search donors as user types.
		const onDonorFilter = function ( inputValue ) {
			if ( ! inputValue || inputValue.length < 2 ) {
				return;
			}
			apiFetch( {
				path:
					'/wp/v2/skdon_donor?search=' +
					encodeURIComponent( inputValue ) +
					'&per_page=10',
			} ).then( function ( results ) {
				setDonorOptions(
					results.map( function ( d ) {
						return {
							value: String( d.id ),
							label: d.title.rendered,
						};
					} )
				);
			} );
		};

		// Select a donor from the combobox.
		const onDonorChange = function ( value ) {
			const id = value ? parseInt( value, 10 ) : 0;
			m.set( '_skdon_donor_id', id );

			if ( id ) {
				const match = donorOptions.find( function ( o ) {
					return o.value === value;
				} );
				if ( match ) {
					setSelectedLabel( match.label );
					// Auto-fill display name if empty.
					if ( ! m.meta._skdon_donor_display_name ) {
						m.set( '_skdon_donor_display_name', match.label );
					}
				}
			} else {
				setSelectedLabel( '' );
			}
		};

		// Quick-create donor.
		const handleQuickCreate = function () {
			if ( ! qcName.trim() ) {
				return;
			}

			setQcSaving( true );
			setQcNotice( null );

			apiFetch( {
				path: '/shelter-donations/v1/donors/find-or-create',
				method: 'POST',
				data: { display_name: qcName.trim() },
			} )
				.then( function ( result ) {
					const id = result.id;
					const name = result.display_name;
					const isNew = result.created;

					// Update donor combobox.
					setDonorOptions( [ { value: String( id ), label: name } ] );
					setSelectedLabel( name );
					m.set( '_skdon_donor_id', id );

					// Auto-fill display name if empty.
					if ( ! m.meta._skdon_donor_display_name ) {
						m.set( '_skdon_donor_display_name', name );
					}

					setQcNotice( {
						status: 'success',
						message: isNew
							? __( 'New donor created.', 'shelterkit-donations' )
							: __(
									'Linked to existing donor.',
									'shelterkit-donations'
							  ),
					} );
					setQcName( '' );
					setQcSaving( false );

					// Collapse after brief delay.
					setTimeout( function () {
						setShowQC( false );
						setQcNotice( null );
					}, 2000 );
				} )
				.catch( function ( error ) {
					setQcNotice( {
						status: 'error',
						message:
							error.message ||
							__(
								'Failed to create donor.',
								'shelterkit-donations'
							),
					} );
					setQcSaving( false );
				} );
		};

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'sd-donation-info',
				title: __( 'Donation Info', 'shelterkit-donations' ),
			},
			// Donor combobox.
			el( ComboboxControl, {
				label: __( 'Donated By', 'shelterkit-donations' ),
				value: m.meta._skdon_donor_id
					? String( m.meta._skdon_donor_id )
					: null,
				options: donorOptions,
				onFilterValueChange: onDonorFilter,
				onChange: onDonorChange,
				__nextHasNoMarginBottom: true,
			} ),

			// Quick-create toggle.
			el(
				'div',
				{ style: { marginBottom: '16px' } },
				el(
					Button,
					{
						variant: 'link',
						onClick() {
							setShowQC( ! showQC );
							setQcNotice( null );
						},
					},
					showQC
						? __( 'Cancel', 'shelterkit-donations' )
						: __( '+ New Donor', 'shelterkit-donations' )
				)
			),

			// Quick-create form.
			showQC &&
				el(
					'div',
					{
						style: {
							padding: '12px',
							background: '#f0f0f1',
							borderRadius: '4px',
							marginBottom: '16px',
						},
					},
					el( TextControl, {
						label: __( 'Donor Name', 'shelterkit-donations' ),
						value: qcName,
						onChange: setQcName,
						placeholder: __(
							'e.g. John & Mary Smith',
							'shelterkit-donations'
						),
						onKeyDown( e ) {
							if ( e.key === 'Enter' ) {
								e.preventDefault();
								handleQuickCreate();
							}
						},
						__nextHasNoMarginBottom: true,
					} ),
					el(
						Button,
						{
							variant: 'secondary',
							onClick: handleQuickCreate,
							isBusy: qcSaving,
							disabled: ! qcName.trim() || qcSaving,
							style: { marginTop: '8px' },
						},
						__( 'Create Donor', 'shelterkit-donations' )
					),
					qcNotice &&
						el(
							Notice,
							{
								status: qcNotice.status,
								isDismissible: false,
								style: { marginTop: '8px' },
							},
							qcNotice.message
						)
				),

			// Display name override.
			el( TextControl, {
				label: __( 'Display Name', 'shelterkit-donations' ),
				value: m.meta._skdon_donor_display_name || '',
				onChange( v ) {
					m.set( '_skdon_donor_display_name', v );
				},
				help: __(
					'Name shown on the memorial wall. Leave empty to pull from donor record.',
					'shelterkit-donations'
				),
				__nextHasNoMarginBottom: true,
			} ),

			// Amount.
			el( TextControl, {
				label: __( 'Amount', 'shelterkit-donations' ),
				value: m.meta._skdon_amount
					? String( m.meta._skdon_amount )
					: '',
				onChange( v ) {
					m.set( '_skdon_amount', parseFloat( v ) || 0 );
				},
				type: 'number',
				min: 0,
				step: '0.01',
				__nextHasNoMarginBottom: true,
			} ),

			// Date.
			el( TextControl, {
				label: __( 'Date', 'shelterkit-donations' ),
				value: ( m.meta._skdon_donation_date || '' ).substring( 0, 10 ),
				onChange( v ) {
					m.set( '_skdon_donation_date', v );
				},
				type: 'date',
				__nextHasNoMarginBottom: true,
			} ),

			// Anonymous toggle.
			el( ToggleControl, {
				label: __( 'Anonymous', 'shelterkit-donations' ),
				checked: !! m.meta._skdon_is_anonymous,
				onChange( v ) {
					m.set( '_skdon_is_anonymous', v );
				},
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	// ── Panel 3: Family Notification ──

	function FamilyNotificationPanel() {
		const m = useMemorialMeta();
		const enabled = !! m.meta._skdon_notify_family_enabled;

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'sd-family-notification',
				title: __( 'Family Notification', 'shelterkit-donations' ),
			},
			el( ToggleControl, {
				label: __( 'Notify Family', 'shelterkit-donations' ),
				checked: enabled,
				onChange( v ) {
					m.set( '_skdon_notify_family_enabled', v );
				},
				__nextHasNoMarginBottom: true,
			} ),
			enabled &&
				el(
					Fragment,
					{},
					el( TextControl, {
						label: __( 'Family Name', 'shelterkit-donations' ),
						value: m.meta._skdon_notify_family_name || '',
						onChange( v ) {
							m.set( '_skdon_notify_family_name', v );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( TextControl, {
						label: __( 'Family Email', 'shelterkit-donations' ),
						value: m.meta._skdon_notify_family_email || '',
						onChange( v ) {
							m.set( '_skdon_notify_family_email', v );
						},
						type: 'email',
						__nextHasNoMarginBottom: true,
					} )
				),
			m.meta._skdon_family_notified_date &&
				el(
					'p',
					{
						style: {
							color: '#757575',
							fontSize: '12px',
							marginTop: '12px',
						},
					},
					__( 'Notification sent:', 'shelterkit-donations' ),
					' ',
					el( 'strong', {}, m.meta._skdon_family_notified_date )
				)
		);
	}

	// ── Pre-publish validation ──

	function PrePublishValidationPanel() {
		const m = useMemorialMeta();

		const errors = [];

		if (
			! m.meta._skdon_honoree_name ||
			! m.meta._skdon_honoree_name.trim()
		) {
			errors.push(
				__( 'Honoree Name is required.', 'shelterkit-donations' )
			);
		}
		if ( ! m.meta._skdon_memorial_type ) {
			errors.push(
				__( 'Memorial Type is required.', 'shelterkit-donations' )
			);
		}

		if ( errors.length === 0 ) {
			return null;
		}

		return el(
			PluginPrePublishPanel,
			{
				title: __( 'Memorial: Missing Fields', 'shelterkit-donations' ),
				initialOpen: true,
			},
			el(
				'ul',
				{ style: { margin: 0, paddingLeft: '20px', color: '#d63638' } },
				errors.map( function ( msg ) {
					return el( 'li', { key: msg }, msg );
				} )
			)
		);
	}

	// ── Register ──

	registerPlugin( 'sd-memorial-panels', {
		render: MemorialPanels,
		icon: 'heart',
	} );
} )( window.wp );
