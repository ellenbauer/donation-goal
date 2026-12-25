<?php
/**
 * Turns text into dates and amounts. No WordPress functions here, so tests/run.php can load it on its own.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns "NZ$1,250.50", "1.250,50 €" or "-20" into cents.
 *
 * @param string $value Text from a form or a sheet.
 * @return int|null Null if it is not an amount.
 */
function donation_goal_parse_amount( $value ) {
	$value = preg_replace( '/[\s\x{00A0}\x{202F}\']+/u', '', (string) $value );
	// Allow a currency code or symbol before or after the number, but not other words.
	if ( ! preg_match( '/^(-?)(?:[A-Z]{0,3}\p{Sc}?)(-?)(\d[\d.,]*)(?:\p{Sc}|[A-Z]{3})?$/u', $value, $match ) ) {
		return null;
	}
	$number = $match[3];

	// A separator followed by one or two digits at the end is the decimal point. Everything else groups thousands.
	$decimals = '';
	if ( preg_match( '/^(.*)[.,](\d{1,2})$/', $number, $parts ) ) {
		$number   = $parts[1];
		$decimals = $parts[2];
	}
	if ( ! preg_match( '/^(\d+|\d{1,3}([.,]\d{3})+)$/', $number ) ) {
		return null;
	}
	$whole = preg_replace( '/\D/', '', $number );
	if ( strlen( $whole ) > 12 ) {
		return null;
	}
	$cents = (int) $whole * 100 + (int) str_pad( $decimals, 2, '0' );
	return ( '-' === $match[1] || '-' === $match[2] ) ? -$cents : $cents;
}

/**
 * Turns a date into Y-m-d.
 *
 * @param string $value     Text such as 2026-12-24, 24/12/2026 or 24 Dec 2026.
 * @param bool   $day_first Whether 03/04/2026 means 3 April.
 * @return string|null Null if it is not a date.
 */
function donation_goal_parse_date( $value, $day_first = true ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m ) ) {
		list( , $year, $month, $day ) = $m;
	} elseif ( preg_match( '#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $value, $m ) ) {
		$year = $m[3];
		list( $day, $month ) = $day_first ? array( $m[1], $m[2] ) : array( $m[2], $m[1] );
	} elseif ( preg_match( '/^(?=.*[a-z]{3})(?=.*\b\d{4}\b)(?=.*\b\d{1,2}\b)[a-z0-9 ,.]+$/i', $value ) ) {
		$parsed = date_parse( $value );
		if ( $parsed['error_count'] || $parsed['warning_count'] || ! $parsed['year'] || ! $parsed['month'] || ! $parsed['day'] ) {
			return null;
		}
		list( $year, $month, $day ) = array( $parsed['year'], $parsed['month'], $parsed['day'] );
	} elseif ( preg_match( '/^[2-7]\d{4}$/', $value ) ) {
		// A date without date formatting: the number of days since 30 December 1899.
		return gmdate( 'Y-m-d', ( (int) $value - 25569 ) * 86400 );
	} else {
		return null;
	}
	return checkdate( (int) $month, (int) $day, (int) $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : null;
}

/**
 * Whether dates like 03/04/2026 start with the day. Any date that can only be read one way decides it for the whole sheet.
 *
 * @param string[] $dates    All dates in the sheet.
 * @param bool     $fallback Used if every date could be read both ways.
 */
function donation_goal_is_day_first( $dates, $fallback ) {
	foreach ( $dates as $date ) {
		if ( preg_match( '#^\s*(\d{1,2})[/.-](\d{1,2})[/.-]\d{4}\s*$#', (string) $date, $m ) ) {
			if ( $m[1] > 12 ) {
				return true;
			}
			if ( $m[2] > 12 ) {
				return false;
			}
		}
	}
	return $fallback;
}

/**
 * Reads the date and amount columns of a CSV file. Other columns, such as names, are never kept.
 *
 * @param string $csv       CSV text.
 * @param bool   $day_first How to read dates that could be both, such as 03/04/2026.
 * @return array { entries: array of date and cents, skipped: row numbers that could not be read }
 */
function donation_goal_parse_csv( $csv, $day_first = true ) {
	$csv    = preg_replace( '/^\xEF\xBB\xBF/', '', $csv );
	$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $handle, $csv ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	rewind( $handle );
	$rows = array();
	// phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
	while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
		$rows[] = array_map( 'trim', array_map( 'strval', $row ) );
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions

	$date_column   = 0;
	$amount_column = 1;
	$first_row     = 0;
	if ( $rows ) {
		$header = array_map( 'strtolower', $rows[0] );
		$date   = array_search( 'date', $header, true );
		$amount = array_search( 'amount', $header, true );
		if ( false !== $date && false !== $amount ) {
			$date_column   = $date;
			$amount_column = $amount;
			$first_row     = 1;
		}
	}

	$day_first = donation_goal_is_day_first( array_column( $rows, $date_column ), $day_first );
	$result    = array(
		'entries' => array(),
		'skipped' => array(),
	);
	foreach ( $rows as $index => $row ) {
		if ( $index < $first_row || '' === implode( '', $row ) ) {
			continue;
		}
		$date  = donation_goal_parse_date( $row[ $date_column ] ?? '', $day_first );
		$cents = donation_goal_parse_amount( $row[ $amount_column ] ?? '' );
		if ( null === $date || null === $cents ) {
			$result['skipped'][] = $index + 1;
			continue;
		}
		$result['entries'][] = array(
			'date'  => $date,
			'cents' => $cents,
		);
	}
	return $result;
}
