<?php
/**
 * Runs only when the plugin is deleted, not when it is deactivated or updated.
 *
 * @package DonationGoal
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
delete_option( 'donation_goal_entries' );
wp_unschedule_hook( 'donation_goal_refresh_sheet' );
$donation_goal_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'donation_goal_sheet_' ) . '%' )
);
array_map( 'delete_option', $donation_goal_options );
