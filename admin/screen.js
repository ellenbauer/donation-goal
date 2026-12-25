/**
 * The Donations screen under Tools.
 */
( function ( wp ) {
	const { createElement: el, createRoot, useCallback, useEffect, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { Button, Modal, Notice, Spinner } = wp.components;
	const { DonationForm } = window.donationGoal;
	const PATH = '/donation-goal/v1/donations';

	const money = ( cents ) => ( cents / 100 ).toLocaleString( undefined, { minimumFractionDigits: 2 } );
	const day = ( date ) => wp.date.gmdateI18n( wp.date.getSettings().formats.date, date + 'T12:00:00Z' );

	function downloadCsv( donations ) {
		// A leading apostrophe stops spreadsheets from running a note as a formula.
		const cell = ( value ) => '"' + String( value ).replace( /^([=+\-@])/, "'$1" ).replace( /"/g, '""' ) + '"';
		const rows = donations.map( ( { date, cents, note } ) => [ date, ( cents / 100 ).toFixed( 2 ), cell( note ) ].join( ',' ) );
		const link = document.createElement( 'a' );
		link.href = URL.createObjectURL( new Blob( [ [ 'Date,Amount,Note', ...rows ].join( '\n' ) ], { type: 'text/csv' } ) );
		link.download = 'donations.csv';
		link.click();
		URL.revokeObjectURL( link.href );
	}

	function Screen() {
		const [ donations, setDonations ] = useState( null );
		const [ error, setError ] = useState( '' );
		const [ editing, setEditing ] = useState( null );
		const [ deleting, setDeleting ] = useState( null );

		const load = useCallback( () => {
			wp.apiFetch( { path: PATH } ).then( setDonations, ( failure ) => setError( failure.message ) );
		}, [] );
		useEffect( load, [ load ] );

		const remove = () => {
			wp.apiFetch( { path: PATH + '/' + deleting.id, method: 'DELETE' } ).then( load, ( failure ) => setError( failure.message ) );
			setDeleting( null );
		};
		const heading = ( label ) => el( 'th', { scope: 'col' }, label );

		return el(
			'div',
			{ style: { display: 'grid', gap: '24px', maxWidth: '800px' } },
			el( 'p', { style: { margin: 0 } }, __( 'Donations you add here count towards your Donation Goal blocks. No money is taken. Blocks that use a Google Sheet do not use this list.', 'donation-goal' ) ),
			error && el( Notice, { status: 'error', onRemove: () => setError( '' ) }, error ),
			el( DonationForm, { onSaved: load } ),
			! donations && ! error && el( Spinner ),
			donations && ! donations.length && el( 'p', null, __( 'No donations yet.', 'donation-goal' ) ),
			donations &&
				donations.length > 0 &&
				el(
					'div',
					null,
					el(
						'table',
						{ className: 'widefat striped' },
						el(
							'thead',
							null,
							el( 'tr', null, heading( __( 'Date', 'donation-goal' ) ), heading( __( 'Amount', 'donation-goal' ) ), heading( __( 'Note', 'donation-goal' ) ), heading( __( 'Actions', 'donation-goal' ) ) )
						),
						el(
							'tbody',
							null,
							donations.map( ( donation ) =>
								el(
									'tr',
									{ key: donation.id },
									el( 'td', null, day( donation.date ) ),
									el( 'td', null, money( donation.cents ) ),
									el( 'td', null, donation.note ),
									el(
										'td',
										null,
										el( Button, { variant: 'link', onClick: () => setEditing( donation ) }, __( 'Edit', 'donation-goal' ) ),
										' ',
										el( Button, { variant: 'link', isDestructive: true, onClick: () => setDeleting( donation ) }, __( 'Delete', 'donation-goal' ) )
									)
								)
							)
						)
					),
					el( Button, { variant: 'secondary', onClick: () => downloadCsv( donations ), style: { marginTop: '16px' } }, __( 'Download as CSV', 'donation-goal' ) )
				),
			editing &&
				el(
					Modal,
					{ title: __( 'Edit donation', 'donation-goal' ), onRequestClose: () => setEditing( null ) },
					el( DonationForm, {
						donation: editing,
						onCancel: () => setEditing( null ),
						onSaved: () => {
							setEditing( null );
							load();
						},
					} )
				),
			deleting &&
				el(
					Modal,
					{ title: __( 'Delete donation?', 'donation-goal' ), onRequestClose: () => setDeleting( null ) },
					/* translators: 1: amount, 2: date. */
					el( 'p', null, sprintf( __( '%1$s from %2$s will no longer count towards your goal.', 'donation-goal' ), money( deleting.cents ), day( deleting.date ) ) ),
					el( Button, { variant: 'primary', isDestructive: true, onClick: remove }, __( 'Delete', 'donation-goal' ) ),
					' ',
					el( Button, { variant: 'tertiary', onClick: () => setDeleting( null ) }, __( 'Cancel', 'donation-goal' ) )
				)
		);
	}

	createRoot( document.getElementById( 'donation-goal-screen' ) ).render( el( Screen ) );
} )( window.wp );
