<?php
/**
 * Tests for reading dates, amounts and sheets. Run: php tests/run.php
 *
 * @package DonationGoal
 */

define( 'ABSPATH', __DIR__ );
error_reporting( E_ALL );
require dirname( __DIR__ ) . '/includes/parse.php';

$failed = 0;
$check  = function ( $label, $actual, $expected ) use ( &$failed ) {
	if ( $actual !== $expected ) {
		++$failed;
		echo "FAIL $label: got " . json_encode( $actual ) . ', expected ' . json_encode( $expected ) . "\n";
	}
};

foreach (
	array(
		'50'          => 5000,
		'50.25'       => 5025,
		'50.5'        => 5050,
		'1,250.50'    => 125050,
		'1.250,50'    => 125050,
		'1,250'       => 125000,
		'1.250'       => 125000,
		'NZ$1,250.50' => 125050,
		'€ 20'        => 2000,
		'20 €'        => 2000,
		'NZD 20'      => 2000,
		'20 NZD'      => 2000,
		'-20'         => -2000,
		'-$20.00'     => -2000,
		'$-20.00'     => -2000,
		'0'           => 0,
		''            => null,
		'fifty'       => null,
		'12,34,56'    => null,
		'10%'         => null,
		'1.2.3'       => null,
		'50 + 20'     => null,
	) as $text => $cents
) {
	$check( "amount '$text'", donation_goal_parse_amount( $text ), $cents );
}

$check( 'ISO date', donation_goal_parse_date( '2026-12-24' ), '2026-12-24' );
$check( 'day first', donation_goal_parse_date( '03/04/2026', true ), '2026-04-03' );
$check( 'month first', donation_goal_parse_date( '03/04/2026', false ), '2026-03-04' );
$check( 'written date', donation_goal_parse_date( '24 Dec 2026' ), '2026-12-24' );
$check( 'US written date', donation_goal_parse_date( 'December 24, 2026' ), '2026-12-24' );
$check( 'unformatted sheet date', donation_goal_parse_date( '46380' ), '2026-12-24' );
$check( 'impossible date', donation_goal_parse_date( '2026-02-30' ), null );
$check( 'not a date', donation_goal_parse_date( 'Total' ), null );
$check( 'relative date', donation_goal_parse_date( 'tomorrow' ), null );

$sheet = donation_goal_parse_csv( "\xEF\xBB\xBFName,Date,Note,Amount\r\nAnna,2026-12-01,\"Bake sale,\nSaturday\",\"NZ\$1,250.50\"\r\n,,,\r\nBen,2026-12-05,,fifty\r\n,,Total,1250.50\r\nCara,2026-12-06,Refund,-50\r\n" );
$check(
	'sheet entries keep only date and cents',
	$sheet['entries'],
	array(
		array( 'date' => '2026-12-01', 'cents' => 125050 ),
		array( 'date' => '2026-12-06', 'cents' => -5000 ),
	)
);
$check( 'sheet skips text amounts and total rows', $sheet['skipped'], array( 4, 5 ) );

$sheet = donation_goal_parse_csv( "03/04/2026,10\n04/25/2026,20\n", true );
$check( 'one clear date decides the order', array_column( $sheet['entries'], 'date' ), array( '2026-03-04', '2026-04-25' ) );
$check( 'empty sheet', donation_goal_parse_csv( '' ), array( 'entries' => array(), 'skipped' => array() ) );

echo $failed ? "$failed failed\n" : "All passed\n";
exit( $failed ? 1 : 0 );
