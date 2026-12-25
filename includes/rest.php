<?php
/**
 * REST API for the editor and the Donations screen. Only for people who can manage donations.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'donation_goal_register_routes' );
/**
 * Registers the routes.
 */
function donation_goal_register_routes() {
	$permission = function () {
		return current_user_can( DONATION_GOAL_CAPABILITY );
	};
	$fields     = array(
		'date'   => array(
			'type'     => 'string',
			'required' => true,
		),
		'amount' => array(
			'type'     => 'string',
			'required' => true,
		),
		'note'   => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
	);

	register_rest_route(
		'donation-goal/v1',
		'/donations',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'donation_goal_get_manual_entries',
				'permission_callback' => $permission,
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'donation_goal_rest_save',
				'permission_callback' => $permission,
				'args'                => $fields,
			),
		)
	);
	register_rest_route(
		'donation-goal/v1',
		'/donations/(?P<id>[a-f0-9-]{36})',
		array(
			array(
				'methods'             => 'PUT',
				'callback'            => 'donation_goal_rest_save',
				'permission_callback' => $permission,
				'args'                => $fields,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => 'donation_goal_rest_delete',
				'permission_callback' => $permission,
			),
		)
	);
	register_rest_route(
		'donation-goal/v1',
		'/sheet',
		array(
			'methods'             => 'POST',
			'callback'            => 'donation_goal_rest_check_sheet',
			'permission_callback' => $permission,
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
 * Adds or changes a donation.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function donation_goal_rest_save( $request ) {
	$date  = donation_goal_parse_date( $request['date'] );
	$cents = donation_goal_parse_amount( $request['amount'] );
	if ( ! $cents || $cents < 0 ) {
		return new WP_Error( 'donation_goal_amount', __( 'Enter an amount above zero, such as 50 or 50.25.', 'donation-goal' ), array( 'status' => 400 ) );
	}
	if ( ! $date || $date > donation_goal_last_valid_date() ) {
		return new WP_Error( 'donation_goal_date', __( 'Enter a date that is not in the future.', 'donation-goal' ), array( 'status' => 400 ) );
	}

	$entries = array_column( donation_goal_get_manual_entries(), null, 'id' );
	$id      = $request['id'] ? $request['id'] : wp_generate_uuid4();
	if ( $request['id'] && ! isset( $entries[ $id ] ) ) {
		return new WP_Error( 'donation_goal_missing', __( 'This donation no longer exists.', 'donation-goal' ), array( 'status' => 404 ) );
	}
	$entries[ $id ] = array(
		'id'    => $id,
		'date'  => $date,
		'cents' => $cents,
		'note'  => $request['note'],
	);
	donation_goal_save_manual_entries( $entries );
	return $entries[ $id ];
}

/**
 * Deletes a donation.
 *
 * @param WP_REST_Request $request Request.
 * @return array
 */
function donation_goal_rest_delete( $request ) {
	$entries = array_column( donation_goal_get_manual_entries(), null, 'id' );
	unset( $entries[ $request['id'] ] );
	donation_goal_save_manual_entries( $entries );
	return array( 'deleted' => true );
}

/**
 * Reads a sheet right now and reports what was found.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function donation_goal_rest_check_sheet( $request ) {
	$csv_url = donation_goal_get_csv_url( $request['url'] );
	if ( ! $csv_url ) {
		return donation_goal_get_sheet( $request['url'] );
	}
	$sheet = donation_goal_refresh_sheet( $csv_url );
	if ( is_wp_error( $sheet ) ) {
		return $sheet;
	}
	return array(
		'count'   => count( $sheet['entries'] ),
		'skipped' => $sheet['skipped'],
	);
}
