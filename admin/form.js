/**
 * The "Add donation" form, shared by the block and the Donations screen.
 */
( function ( wp ) {
	const { createElement: el, useState } = wp.element;
	const { __ } = wp.i18n;
	const { Button, Notice, TextControl } = wp.components;

	const today = () => {
		const now = new Date();
		return [ now.getFullYear(), now.getMonth() + 1, now.getDate() ].map( ( part ) => String( part ).padStart( 2, '0' ) ).join( '-' );
	};

	/**
	 * @param {Object}   props
	 * @param {Object}   props.donation The donation to change. Leave out to add one.
	 * @param {Function} props.onSaved  Called after saving.
	 * @param {Function} props.onCancel Shows a Cancel button.
	 */
	function DonationForm( { donation, onSaved, onCancel } ) {
		const start = donation
			? { amount: ( donation.cents / 100 ).toFixed( 2 ), date: donation.date, note: donation.note }
			: { amount: '', date: today(), note: '' };
		const [ values, setValues ] = useState( start );
		const [ error, setError ] = useState( '' );
		const [ isSaving, setIsSaving ] = useState( false );

		const field = ( name, label, props ) =>
			el( TextControl, {
				label,
				value: values[ name ],
				onChange: ( value ) => setValues( { ...values, [ name ]: value } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
				...props,
			} );

		const save = async ( event ) => {
			event.preventDefault();
			event.stopPropagation();
			setIsSaving( true );
			setError( '' );
			try {
				await wp.apiFetch( {
					path: '/donation-goal/v1/donations' + ( donation ? '/' + donation.id : '' ),
					method: donation ? 'PUT' : 'POST',
					data: values,
				} );
				setIsSaving( false );
				if ( ! donation ) {
					setValues( { ...start, date: values.date } );
				}
				onSaved();
			} catch ( failure ) {
				setIsSaving( false );
				setError( failure.message );
			}
		};

		return el(
			'form',
			{ onSubmit: save, style: { display: 'grid', gap: '16px', maxWidth: '360px' } },
			error && el( Notice, { status: 'error', isDismissible: false }, error ),
			field( 'amount', __( 'Amount', 'donation-goal' ), { inputMode: 'decimal', placeholder: '50.00', required: true } ),
			field( 'date', __( 'Date', 'donation-goal' ), { type: 'date', max: today(), required: true } ),
			field( 'note', __( 'Note (optional)', 'donation-goal' ), {
				help: __( 'For example "Bake sale". Only shown here, never on your site.', 'donation-goal' ),
			} ),
			el(
				'div',
				{ style: { display: 'flex', gap: '8px' } },
				el(
					Button,
					{ variant: 'primary', type: 'submit', isBusy: isSaving, disabled: isSaving, __next40pxDefaultSize: true },
					donation ? __( 'Save', 'donation-goal' ) : __( 'Add donation', 'donation-goal' )
				),
				onCancel && el( Button, { variant: 'tertiary', onClick: onCancel, __next40pxDefaultSize: true }, __( 'Cancel', 'donation-goal' ) )
			)
		);
	}

	window.donationGoal = { DonationForm };
} )( window.wp );
