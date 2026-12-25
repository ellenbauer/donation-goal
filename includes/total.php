<?php
/**
 * The total a block shows.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

/**
 * The total and the date of the latest donation for a block.
 *
 * @param array $attributes Block attributes.
 * @return array { cents: int, latest: string }
 */
function donation_goal_get_total( $attributes ) {
	$total = array(
		'cents'  => 0,
		'latest' => '',
	);

	if ( 'manual' === $attributes['source'] ) {
		$total['cents'] = (int) round( $attributes['raised'] * 100 );
	} else {
		$sheet = donation_goal_get_sheet( $attributes['sheetUrl'] );
		$start = $attributes['startDate'];
		// Today in the time zone that is furthest ahead, because the site and the person filling in the sheet can be in different ones.
		$today = gmdate( 'Y-m-d', time() + 14 * HOUR_IN_SECONDS );
		foreach ( is_wp_error( $sheet ) ? array() : $sheet['entries'] as $entry ) {
			if ( $entry['date'] > $today || ( $start && $entry['date'] < $start ) ) {
				continue;
			}
			$total['cents'] += $entry['cents'];
			if ( $entry['cents'] > 0 ) {
				$total['latest'] = max( $total['latest'], $entry['date'] );
			}
		}
	}

	/**
	 * Filters the total of a block, for example to add donations from a payment form.
	 *
	 * @param array $total      Has cents, and latest: the date of the latest donation (Y-m-d) or empty.
	 * @param array $attributes Block attributes.
	 */
	$total          = apply_filters( 'donation_goal_total', $total, $attributes );
	$total['cents'] = max( 0, $total['cents'] );
	return $total;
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
