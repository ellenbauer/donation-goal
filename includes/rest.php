<?php
/**
 * Lets the block settings read a sheet straight away. Only for editors and administrators.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'donation_goal_register_routes' );
/**
 * Registers the route.
 */
function donation_goal_register_routes() {
	register_rest_route(
		'donation-goal/v1',
		'/sheet',
		array(
			'methods'             => 'POST',
			'callback'            => 'donation_goal_rest_read_sheet',
			'permission_callback' => function () {
				return current_user_can( 'edit_others_posts' );
			},
			'args'                => array(
				'url' => array(
					'type'     => 'string',
					'required' => true,
				),
			),
		)
	);
}

/**
 * Reads a sheet right now and reports what was found.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function donation_goal_rest_read_sheet( $request ) {
	$csv_url = donation_goal_get_csv_url( $request['url'] );
	$sheet   = $csv_url ? donation_goal_refresh_sheet( $csv_url ) : donation_goal_get_sheet( $request['url'] );
	if ( is_wp_error( $sheet ) ) {
		return $sheet;
	}
	return array(
		'count'   => count( $sheet['entries'] ),
		'skipped' => $sheet['skipped'],
	);
}
