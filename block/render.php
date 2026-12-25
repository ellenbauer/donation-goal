<?php
/**
 * Front-end output of the block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DonationGoal
 */

defined( 'ABSPATH' ) || exit;

$donation_goal_total   = donation_goal_get_total( $attributes );
$donation_goal_target  = (int) round( $attributes['goal'] * 100 );
$donation_goal_percent = $donation_goal_target > 0 ? (int) floor( $donation_goal_total['cents'] / $donation_goal_target * 100 ) : 0;
$donation_goal_raised  = donation_goal_format_money( $donation_goal_total['cents'], $attributes['currency'] );
$donation_goal_style   = preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([0-9.,%\/ ]+\)|var\(--wp--preset--color--[a-z0-9-]+\))$/i', $attributes['barColor'] )
	? array( 'style' => '--donation-goal-bar:' . $attributes['barColor'] )
	: array();
$donation_goal_details = array();

if ( $attributes['showPercentage'] && $donation_goal_target > 0 ) {
	/* translators: %s: a number, such as 30. */
	$donation_goal_details[] = sprintf( __( '%s%% of our goal', 'donation-goal' ), number_format_i18n( $donation_goal_percent ) );
}
if ( $attributes['showLatest'] && $donation_goal_total['latest'] ) {
	$donation_goal_details[] = sprintf(
		/* translators: %s: a date. */
		__( 'Latest donation %s', 'donation-goal' ),
		wp_date( get_option( 'date_format' ), strtotime( $donation_goal_total['latest'] . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) )
	);
}
?>
<div <?php echo get_block_wrapper_attributes( $donation_goal_style ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php if ( '' !== $attributes['heading'] ) : ?>
		<p class="donation-goal-heading"><?php echo esc_html( $attributes['heading'] ); ?></p>
	<?php endif; ?>
	<p class="donation-goal-amount">
		<strong><?php echo esc_html( $donation_goal_raised ); ?></strong>
		<?php if ( $donation_goal_target > 0 ) : ?>
			<span>
				<?php
				/* translators: %s: the goal, such as $1,000. */
				echo esc_html( sprintf( __( 'of %s', 'donation-goal' ), donation_goal_format_money( $donation_goal_target, $attributes['currency'] ) ) );
				?>
			</span>
		<?php endif; ?>
	</p>
	<?php if ( $donation_goal_target > 0 ) : ?>
		<div class="donation-goal-bar" role="progressbar" aria-label="<?php esc_attr_e( 'Progress towards our goal', 'donation-goal' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( min( 100, $donation_goal_percent ) ); ?>">
			<span style="width:<?php echo esc_attr( min( 100, $donation_goal_percent ) ); ?>%"></span>
		</div>
	<?php endif; ?>
	<?php if ( $donation_goal_details ) : ?>
		<p class="donation-goal-details"><?php echo esc_html( implode( ' · ', $donation_goal_details ) ); ?></p>
	<?php endif; ?>
</div>
