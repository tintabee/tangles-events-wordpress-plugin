<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Expects $tanglesevents_event (object or null), $tanglesevents_back_url, $tanglesevents_show_description and $tanglesevents_show_signup.
// The featured image is left out when the theme has already shown it in place of the page's own.
?>
<div class="tangles_event_detail">
	<p class="tangles_event_back"><a href="<?php echo esc_url( $tanglesevents_back_url ); ?>">&larr; <?php esc_html_e( 'All events', 'tangles-events' ); ?></a></p>
	<?php if ( null === $tanglesevents_event ) { ?>
		<p><?php esc_html_e( 'This event is not available. It may have finished or is no longer public.', 'tangles-events' ); ?></p>
	<?php } else { ?>
		<?php if ( ! empty( $tanglesevents_event->featured ) && ! tanglesevents_thumbnail_shown() ) { ?>
			<img src="<?php echo esc_url( $tanglesevents_event->featured ); ?>" class="tangles_event_featured" alt=""/>
		<?php } ?>
		<div class="tangles_event_header">
			<?php if ( ! empty( $tanglesevents_event->logo_url ) ) { ?>
				<span class="btn-logo-sm" style="background-image:url('<?php echo esc_url( $tanglesevents_event->logo_url ); ?>')"></span>
			<?php } ?>
			<h2 class="tangles_event_title"><?php echo esc_html( $tanglesevents_event->name ); ?></h2>
		</div>
		<div class="event_row_block">
			<span class="event_row_img_calendar"></span>
			<span class="event_row_block_body"><?php echo esc_html( tangles_events_date_range( $tanglesevents_event->start_datetime, $tanglesevents_event->end_datetime ) ); ?></span>
		</div>
		<?php if ( ! empty( $tanglesevents_event->full_address ) ) { ?>
			<div class="event_row_block">
				<span class="event_row_img_map_pin"></span>
				<span class="event_row_block_body"><?php echo esc_html( $tanglesevents_event->full_address ); ?></span>
			</div>
		<?php } ?>
		<?php if ( isset( $tanglesevents_event->cost ) && (float) $tanglesevents_event->cost > 0 ) { ?>
			<p class="tangles_event_cost">
				<?php
				/* translators: %s: the cost of the event, as a number. */
				echo esc_html( sprintf( __( 'Cost: %s', 'tangles-events' ), number_format_i18n( (float) $tanglesevents_event->cost, 2 ) ) );
				?>
			</p>
		<?php } ?>
		<?php if ( $tanglesevents_show_description && ! empty( $tanglesevents_event->description ) ) { ?>
			<div class="tangles_event_description">
				<?php echo tangles_events_markdown_full( $tanglesevents_event->description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post applied in the function. ?>
			</div>
		<?php } ?>
		<?php if ( $tanglesevents_show_signup && ! empty( $tanglesevents_event->public_key ) && ! empty( $tanglesevents_event->can_sign_up ) ) { ?>
			<?php
			// A core Button block, so the site's theme styles it like every other button on the site.
			echo do_blocks( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the URL and label are escaped below.
				'<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="'
				. esc_url( TANGLESEVENTS_SITE_EVENT_URL . rawurlencode( $tanglesevents_event->public_key ) . '/' ) . '">'
				. esc_html__( 'Sign up on Tangles Events', 'tangles-events' )
				. '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
			);
			?>
		<?php } ?>
	<?php } ?>
</div>
