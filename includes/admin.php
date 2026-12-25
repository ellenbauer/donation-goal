<?php
/**
 * The Donations screen under Tools.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'donation_goal_admin_menu' );
/**
 * Adds the screen.
 */
function donation_goal_admin_menu() {
	$hook = add_management_page(
		__( 'Donations', 'donation-goal' ),
		__( 'Donations', 'donation-goal' ),
		DONATION_GOAL_CAPABILITY,
		'donation-goal',
		function () {
			echo '<div class="wrap"><h1>' . esc_html__( 'Donations', 'donation-goal' ) . '</h1><div id="donation-goal-screen"></div></div>';
		}
	);
	add_action(
		'admin_enqueue_scripts',
		function ( $current ) use ( $hook ) {
			if ( $current !== $hook ) {
				return;
			}
			wp_enqueue_style( 'wp-components' );
			wp_enqueue_script(
				'donation-goal-screen',
				plugins_url( 'admin/screen.js', __DIR__ ),
				array( 'donation-goal-form', 'wp-api-fetch', 'wp-components', 'wp-date', 'wp-element', 'wp-i18n' ),
				DONATION_GOAL_VERSION,
				true
			);
		}
	);
}
