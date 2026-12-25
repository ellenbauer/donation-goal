<?php
/**
 * Plugin Name:       Donation Goal
 * Description:       A block that shows how much you have raised towards a goal. Add donations by hand or read them from a Google Sheet. No payment account needed.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Ellen Bauer
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       donation-goal
 *
 * This plugin never takes payments. It only shows amounts that were recorded elsewhere.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

const DONATION_GOAL_VERSION    = '0.1.0';
const DONATION_GOAL_OPTION     = 'donation_goal_entries';
const DONATION_GOAL_CAPABILITY = 'edit_others_posts'; // Editors and administrators.

require_once __DIR__ . '/includes/parse.php';
require_once __DIR__ . '/includes/entries.php';
require_once __DIR__ . '/includes/sheet.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/admin.php';

add_action( 'init', 'donation_goal_register_block' );
/**
 * Registers the block.
 */
function donation_goal_register_block() {
	wp_register_script(
		'donation-goal-form',
		plugins_url( 'admin/form.js', __FILE__ ),
		array( 'wp-api-fetch', 'wp-components', 'wp-element', 'wp-i18n' ),
		DONATION_GOAL_VERSION,
		true
	);
	register_block_type( __DIR__ . '/block' );
}
