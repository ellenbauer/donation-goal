( function ( wp ) {
	const { createElement: el, useState } = wp.element;
	const { __, _n, sprintf } = wp.i18n;
	const { InspectorControls, PanelColorSettings, useBlockProps } = wp.blockEditor;
	const { Button, Disabled, Notice, PanelBody, RadioControl, TextControl, ToggleControl } = wp.components;
	const SIZE = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

	/** The Google Sheet link, with a button that reads the sheet right now. */
	function SheetSettings( { url, onChange, onRead } ) {
		const [ result, setResult ] = useState( null );
		const [ isReading, setIsReading ] = useState( false );

		const read = async () => {
			setIsReading( true );
			setResult( null );
			try {
				const { count, skipped } = await wp.apiFetch( { path: '/donation-goal/v1/sheet', method: 'POST', data: { url } } );
				/* translators: %d: number of donations. */
				let message = sprintf( _n( '%d donation found.', '%d donations found.', count, 'donation-goal' ), count );
				if ( skipped.length ) {
					/* translators: %s: row numbers, such as 4, 7. */
					message += ' ' + sprintf( __( 'Not counted, please check these rows: %s.', 'donation-goal' ), skipped.slice( 0, 10 ).join( ', ' ) + ( skipped.length > 10 ? '…' : '' ) );
				}
				setResult( { status: skipped.length ? 'warning' : 'success', message } );
				onRead();
			} catch ( failure ) {
				setResult( { status: 'error', message: failure.message } );
			}
			setIsReading( false );
		};

		return el(
			'div',
			{ style: { display: 'grid', gap: '16px', justifyItems: 'start' } },
			el( TextControl, {
				label: __( 'Google Sheet link', 'donation-goal' ),
				type: 'url',
				value: url,
				onChange: ( value ) => {
					setResult( null );
					onChange( value.trim() );
				},
				help: __( 'In Google Sheets, go to File > Share > Publish to web and choose only the tab with a "Date" and an "Amount" column. Keep names in another tab. The block checks for changes about once an hour.', 'donation-goal' ),
				...SIZE,
			} ),
			el( Button, { variant: 'secondary', onClick: read, isBusy: isReading, disabled: ! url || isReading, __next40pxDefaultSize: true }, __( 'Read sheet now', 'donation-goal' ) ),
			result && el( Notice, { status: result.status, isDismissible: false }, result.message )
		);
	}

	function Edit( { attributes, setAttributes } ) {
		const [ version, setVersion ] = useState( 0 );
		const refresh = () => setVersion( ( current ) => current + 1 );
		const isSheet = 'sheet' === attributes.source;

		const text = ( name, label, props ) =>
			el( TextControl, { label, value: attributes[ name ], onChange: ( value ) => setAttributes( { [ name ]: value } ), ...SIZE, ...props } );
		const toggle = ( name, label ) =>
			el( ToggleControl, { label, checked: attributes[ name ], onChange: ( value ) => setAttributes( { [ name ]: value } ), __nextHasNoMarginBottom: true } );

		return el(
			'div',
			useBlockProps( { className: 'donation-goal-editor' } ),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Donations', 'donation-goal' ) },
					el( RadioControl, {
						label: __( 'Where does the total come from?', 'donation-goal' ),
						selected: attributes.source,
						options: [
							{ label: __( 'A Google Sheet', 'donation-goal' ), value: 'sheet' },
							{ label: __( 'I type it in', 'donation-goal' ), value: 'manual' },
						],
						onChange: ( source ) => setAttributes( { source } ),
					} ),
					el( 'br' ),
					isSheet
						? el( SheetSettings, { url: attributes.sheetUrl, onChange: ( sheetUrl ) => setAttributes( { sheetUrl } ), onRead: refresh } )
						: text( 'raised', __( 'Raised so far', 'donation-goal' ), {
								type: 'number',
								min: 0,
								step: '0.01',
								value: attributes.raised || '',
								onChange: ( value ) => setAttributes( { raised: Math.max( 0, Number( value ) || 0 ) } ),
								help: __( 'Update the page to show the new total to visitors.', 'donation-goal' ),
						  } )
				),
				el(
					PanelBody,
					{ title: __( 'Goal', 'donation-goal' ) },
					el(
						'div',
						{ style: { display: 'grid', gap: '16px' } },
						text( 'goal', __( 'Goal', 'donation-goal' ), {
							type: 'number',
							min: 0,
							value: attributes.goal || '',
							onChange: ( value ) => setAttributes( { goal: Math.max( 0, Number( value ) || 0 ) } ),
							help: __( 'Leave empty to only show the total.', 'donation-goal' ),
						} ),
						text( 'currency', __( 'Currency symbol', 'donation-goal' ) ),
						isSheet && text( 'startDate', __( 'Count from', 'donation-goal' ), { type: 'date', help: __( 'Leave empty to count all donations.', 'donation-goal' ) } ),
						text( 'heading', __( 'Heading', 'donation-goal' ) ),
						toggle( 'showPercentage', __( 'Show percentage', 'donation-goal' ) ),
						isSheet && toggle( 'showLatest', __( 'Show date of latest donation', 'donation-goal' ) )
					)
				)
			),
			el(
				InspectorControls,
				{ group: 'styles' },
				el( PanelColorSettings, {
					title: __( 'Progress bar', 'donation-goal' ),
					colorSettings: [ { label: __( 'Bar', 'donation-goal' ), value: attributes.barColor || undefined, onChange: ( value ) => setAttributes( { barColor: value || '' } ) } ],
				} )
			),
			el(
				Disabled,
				null,
				el( wp.serverSideRender, { key: version, block: 'donation-goal/goal', attributes, skipBlockSupportAttributes: true } )
			)
		);
	}

	wp.blocks.registerBlockType( 'donation-goal/goal', { edit: Edit, save: () => null } );
} )( window.wp );
