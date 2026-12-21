( function( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps, useInnerBlocksProps } = wp.blockEditor;
	const { PanelBody, TextControl, SelectControl } = wp.components;
	const { __, sprintf } = wp.i18n;

	// The icons render.php can draw, by the Dashicon name it stores.
	const ICONS = [
		{ value: 'heart', label: __( 'Heart', 'shelterkit-donations' ) },
		{ value: 'groups', label: __( 'People', 'shelterkit-donations' ) },
		{ value: 'format-quote', label: __( 'Quote', 'shelterkit-donations' ) },
		{ value: '', label: __( 'None', 'shelterkit-donations' ) },
	];

	const ALLOWED_BLOCKS = [
		'shelter-donations/donation-form',
		'shelter-donations/membership-form',
		'shelter-donations/memorial-form',
	];

	const DEFAULT_TEMPLATE = [
		[ 'shelter-donations/donation-form', {} ],
		[ 'shelter-donations/membership-form', {} ],
		[ 'shelter-donations/memorial-form', {} ],
	];

	const Edit = function( props ) {
		const { attributes, setAttributes, accentColor } = props;
		const blockProps = useBlockProps( { className: 'sd-contribution-tabs', style: accentStyle( accentColor ) } );

		const innerBlocksProps = useInnerBlocksProps(
			{ className: 'sd-tabs-editor-panels' },
			{
				allowedBlocks: ALLOWED_BLOCKS,
				template: DEFAULT_TEMPLATE,
				templateLock: false,
				renderAppender: wp.blockEditor.InnerBlocks.ButtonBlockAppender,
			}
		);

		var tabLabels = attributes.tabLabels || [];
		var tabIcons = attributes.tabIcons || [];

		return el( Fragment, {},
			el( InspectorControls, {},
				el( PanelBody, { title: __( 'Tab Settings', 'shelterkit-donations' ), initialOpen: true },
					tabLabels.map( function( label, i ) {
						return el( Fragment, { key: i },
							el( TextControl, {
								/* translators: %d: the tab's position, 1 for the first. */
								label: sprintf( __( 'Tab %d Label', 'shelterkit-donations' ), i + 1 ),
								value: label,
								onChange: function( value ) {
									var newLabels = tabLabels.slice();
									newLabels[ i ] = value;
									setAttributes( { tabLabels: newLabels } );
								},
								__nextHasNoMarginBottom: true,
							} ),
							el( SelectControl, {
								/* translators: %d: the tab's position, 1 for the first. */
								label: sprintf( __( 'Tab %d Icon', 'shelterkit-donations' ), i + 1 ),
								value: tabIcons[ i ] || '',
								options: ICONS,
								onChange: function( value ) {
									var newIcons = tabLabels.map( function( _, j ) { return tabIcons[ j ] || ''; } );
									newIcons[ i ] = value;
									setAttributes( { tabIcons: newIcons } );
								},
								__nextHasNoMarginBottom: true,
							} )
						);
					} ),
					el( SelectControl, {
						label: __( 'Default Tab', 'shelterkit-donations' ),
						value: String( attributes.defaultTab || 0 ),
						options: tabLabels.map( function( label, i ) {
							return { value: String( i ), label: label };
						} ),
						onChange: function( value ) {
							setAttributes( { defaultTab: parseInt( value, 10 ) } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			el( 'div', blockProps,
				el( 'div', { className: 'sd-tabs-editor-header' },
					tabLabels.map( function( label, i ) {
						return el( 'span', {
							key: i,
							className: 'sd-tabs-editor-tab' + ( i === ( attributes.defaultTab || 0 ) ? ' sd-tab-active' : '' ),
						}, label );
					} )
				),
				el( 'div', innerBlocksProps )
			)
		);
	};

	function accentStyle( accentColor ) {
		const color = ( accentColor && accentColor.color ) || window.skdonTabsBrandColor;
		return color ? { '--sd-accent': color } : {};
	}

	wp.blocks.registerBlockType( 'shelter-donations/contribution-tabs', {
		edit: window.skdonWithAccent( Edit ),
		save: function() {
			return el( wp.blockEditor.InnerBlocks.Content );
		},
	} );
} )( window.wp );
