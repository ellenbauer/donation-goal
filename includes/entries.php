<?php
/**
 * Donations that were typed in, and the total for a block.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

/**
 * All donations added by hand, newest first. Each has: id, date (Y-m-d), cents, note.
 */
function donation_goal_get_manual_entries() {
	$entries = get_option( DONATION_GOAL_OPTION, array() );
	$entries = is_array( $entries ) ? array_values( $entries ) : array();
	usort(
		$entries,
		function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] );
		}
	);
	return $entries;
}

/**
 * Saves the donations added by hand.
 *
 * @param array $entries Donations.
 */
function donation_goal_save_manual_entries( $entries ) {
	update_option( DONATION_GOAL_OPTION, array_values( $entries ), false );
}

/**
 * The total and the date of the latest donation for a block.
 *
 * @param array $attributes Block attributes.
 * @return array { cents: int, latest: string }
 */
function donation_goal_get_total( $attributes ) {
	if ( 'sheet' === ( $attributes['source'] ?? 'manual' ) ) {
		$sheet   = donation_goal_get_sheet( $attributes['sheetUrl'] ?? '' );
		$entries = is_wp_error( $sheet ) ? array() : $sheet['entries'];
	} else {
		$entries = donation_goal_get_manual_entries();
	}

	/**
	 * Filters the donations a block counts, for example to add donations from a payment form.
	 *
	 * @param array $entries    Each has a date (Y-m-d) and cents.
	 * @param array $attributes Block attributes.
	 */
	$entries = apply_filters( 'donation_goal_entries', $entries, $attributes );

	$start = $attributes['startDate'] ?? '';
	$today = donation_goal_last_valid_date();
	$total = array(
		'cents'  => 0,
		'latest' => '',
	);
	foreach ( $entries as $entry ) {
		if ( $entry['date'] > $today || ( $start && $entry['date'] < $start ) ) {
			continue;
		}
		$total['cents'] += $entry['cents'];
		if ( $entry['cents'] > 0 ) {
			$total['latest'] = max( $total['latest'], $entry['date'] );
		}
	}
	$total['cents'] = max( 0, $total['cents'] );
	return $total;
}

/**
 * Today in the time zone that is furthest ahead. The site and the person adding a donation can be in different
 * time zones, so "today" for that person may still be tomorrow for the site.
 */
function donation_goal_last_valid_date() {
	return gmdate( 'Y-m-d', time() + 14 * HOUR_IN_SECONDS );
}

/**
 * Formats cents, without decimals for whole amounts.
 *
 * @param int    $cents    Amount in cents.
 * @param string $currency Symbol to show in front.
 */
function donation_goal_format_money( $cents, $currency ) {
	return $currency . number_format_i18n( $cents / 100, $cents % 100 ? 2 : 0 );
}
