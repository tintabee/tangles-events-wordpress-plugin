<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="event_row_container event_row_container_compact">
	<div class="event_row_date">
		<span class="event_row_day_of_week"><?php echo esc_html(strtoupper(tangles_events_extract_day($tanglesevents_event->start_datetime))); ?></span>
		<span class="event_row_day_of_month"><?php echo esc_html(tangles_events_extract_date($tanglesevents_event->start_datetime)); ?></span>
		<span class="event_row_month"><?php echo esc_html(tangles_events_extract_short_month($tanglesevents_event->start_datetime)); ?></span>
	</div>
	<div class="event_row_body_compact">
		<h4 class="event_row_title">
			<?php if (!empty($tanglesevents_event->public_key)) {?>
				<a href="<?php echo esc_url(tanglesevents_event_url($tanglesevents_event->public_key)); ?>"><?php echo esc_html($tanglesevents_event->name); ?></a>
			<?php } else {
			    echo esc_html($tanglesevents_event->name);
			}?>
		</h4>
		<div class="event_row_block">
	 		<span class="event_row_img_calendar"></span>
			<span class="event_row_block_body"><?php echo esc_html(tangles_events_start_date_summary($tanglesevents_event->start_datetime)); ?></span>
		</div>
		<div class="event_row_block">
	 		<span class="event_row_img_calendar"></span>
			<span class="event_row_block_body"><?php echo esc_html(tangles_events_end_date_summary($tanglesevents_event->end_datetime)); ?></span>
		</div>
		<?php if (!empty($tanglesevents_event->full_address)) {?>
			<div class="event_row_block">
		 		<span class="event_row_img_map_pin"></span>
				<span class="event_row_block_body"><?php echo esc_html($tanglesevents_event->full_address); ?></span>
			</div>
		<?php }?>
	</div>
</div>
