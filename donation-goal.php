<?php
/**
 * Plugin Name:       Donation Goal
 * Description:       A block that shows how much you have raised towards a goal. Type in the total or read it from a Google Sheet. No payment account needed.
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

require_once __DIR__ . '/includes/parse.php';
require_once __DIR__ . '/includes/sheet.php';
require_once __DIR__ . '/includes/total.php';
require_once __DIR__ . '/includes/rest.php';

add_action( 'init', 'donation_goal_register_block' );
/**
 * Registers the block.
 */
function donation_goal_register_block() {
	register_block_type( __DIR__ . '/block' );
}
