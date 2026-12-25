<?php
/**
 * Reads donations from a Google Sheet that is shared by link or published to the web.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

const DONATION_GOAL_SHEET_PREFIX = 'donation_goal_sheet_';
const DONATION_GOAL_SHEET_BYTES  = 1048576;

/**
 * Turns any Google Sheets link into its CSV link. Only Google Sheets links are accepted, so the site never fetches other addresses.
 *
 * @param string $url A share link or a "Publish to web" link.
 * @return string Empty if it is not a Google Sheets link.
 */
function donation_goal_get_csv_url( $url ) {
	$parts = wp_parse_url( trim( (string) $url ) );
	if ( ! $parts || 'https' !== ( $parts['scheme'] ?? '' ) || 'docs.google.com' !== ( $parts['host'] ?? '' ) ) {
		return '';
	}
	// The tab is in the query, the fragment or both.
	$gid = preg_match( '/(?:^|&)gid=(\d+)/', ( $parts['query'] ?? '' ) . '&' . ( $parts['fragment'] ?? '' ), $match ) ? $match[1] : '';

	if ( preg_match( '#^/spreadsheets/d/e/([\w-]+)/pub(html)?$#', $parts['path'] ?? '', $match ) ) {
		return 'https://docs.google.com/spreadsheets/d/e/' . $match[1] . '/pub?output=csv' . ( '' !== $gid ? '&single=true&gid=' . $gid : '' );
	}
	if ( preg_match( '#^/spreadsheets/(?:u/\d+/)?d/([\w-]{20,})(/|$)#', $parts['path'] ?? '', $match ) ) {
		return 'https://docs.google.com/spreadsheets/d/' . $match[1] . '/export?format=csv' . ( '' !== $gid ? '&gid=' . $gid : '' );
	}
	return '';
}

/**
 * The donations in a sheet. Visitors get the saved copy, and an old copy is refreshed in the background.
 *
 * @param string $url Google Sheets link.
 * @return array|WP_Error { entries, skipped, checked }
 */
function donation_goal_get_sheet( $url ) {
	$csv_url = donation_goal_get_csv_url( $url );
	if ( ! $csv_url ) {
		return new WP_Error( 'donation_goal_link', __( 'This is not a Google Sheets link.', 'donation-goal' ), array( 'status' => 400 ) );
	}
	$saved = get_option( DONATION_GOAL_SHEET_PREFIX . md5( $csv_url ) );
	if ( ! is_array( $saved ) ) {
		// After a failed first try, wait before asking Google again.
		if ( get_transient( DONATION_GOAL_SHEET_PREFIX . md5( $csv_url ) ) ) {
			return new WP_Error( 'donation_goal_wait', __( 'The sheet could not be read. It will be tried again in a few minutes.', 'donation-goal' ), array( 'status' => 502 ) );
		}
		return donation_goal_refresh_sheet( $csv_url );
	}
	if ( $saved['checked'] < time() - HOUR_IN_SECONDS && ! wp_next_scheduled( 'donation_goal_refresh_sheet', array( $csv_url ) ) ) {
		wp_schedule_single_event( time(), 'donation_goal_refresh_sheet', array( $csv_url ) );
	}
	return $saved;
}

add_action( 'donation_goal_refresh_sheet', 'donation_goal_refresh_sheet' );
/**
 * Fetches a sheet and saves its dates and amounts. If that fails, the last good copy stays.
 *
 * @param string $csv_url Link from donation_goal_get_csv_url().
 * @return array|WP_Error
 */
function donation_goal_refresh_sheet( $csv_url ) {
	$key      = DONATION_GOAL_SHEET_PREFIX . md5( $csv_url );
	$response = wp_safe_remote_get(
		$csv_url,
		array(
			'timeout'             => 8,
			'limit_response_size' => DONATION_GOAL_SHEET_BYTES,
		)
	);

	$error = '';
	$body  = wp_remote_retrieve_body( $response );
	if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) >= 500 ) {
		$error = __( 'Google Sheets could not be reached. Please try again.', 'donation-goal' );
	} elseif ( 200 !== wp_remote_retrieve_response_code( $response ) || false === strpos( (string) wp_remote_retrieve_header( $response, 'content-type' ), 'text/csv' ) ) {
		$error = __( 'The sheet cannot be opened. In Google Sheets, go to File > Share > Publish to web, publish the tab with your dates and amounts, and paste that link here.', 'donation-goal' );
	} elseif ( strlen( $body ) >= DONATION_GOAL_SHEET_BYTES ) {
		$error = __( 'The sheet is too big. Please use a sheet with only your donations.', 'donation-goal' );
	}

	$sheet = $error ? array() : donation_goal_parse_csv( $body, 'en_US' !== get_locale() );
	if ( ! $error && ! $sheet['entries'] && $sheet['skipped'] ) {
		$error = __( 'No donations found. The sheet needs a "Date" and an "Amount" column.', 'donation-goal' );
	}
	if ( $error ) {
		$saved = get_option( $key );
		if ( is_array( $saved ) ) {
			$saved['checked'] = time(); // Keep the last good copy and try again in an hour.
			update_option( $key, $saved, false );
		} else {
			set_transient( $key, 1, 5 * MINUTE_IN_SECONDS );
		}
		return new WP_Error( 'donation_goal_sheet', $error, array( 'status' => 502 ) );
	}

	delete_transient( $key );
	$sheet['checked'] = time();
	update_option( $key, $sheet, false );
	return $sheet;
}
