<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="event_row_container">
	<div class="event_row_date">
		<span class="event_row_day_of_week"><?php echo esc_html(strtoupper(tangles_events_extract_day($tanglesevents_event->start_datetime))); ?></span>
		<span class="event_row_day_of_month"><?php echo esc_html(tangles_events_extract_date($tanglesevents_event->start_datetime)); ?></span>
		<?php if (!empty($tanglesevents_event->logo_url)) {?>
			<button type="button" class="btn-logo-sm" style="background-image:url('<?php echo esc_url($tanglesevents_event->logo_url) ?>')"></button>
		<?php } else {?>
			<button type="button" class="btn-logo-sm"><?php echo esc_html(tangles_events_get_ident($tanglesevents_event->name)); ?></button>
		<?php }?>
	</div>
	<div class="event_row_body">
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
		<?php }
		if (!empty($tanglesevents_show_description) && !empty($tanglesevents_event->description)) {
		    echo '<p>' . wp_kses_post(wptexturize(convert_smilies(tangles_events_markdown($tanglesevents_event->description)))) . '</p>';
		}?>
	</div>
	<div class="event_row_image_container">
		<?php if (!empty($tanglesevents_event->featured)) {?>
		<img src="<?php echo esc_url($tanglesevents_event->featured) ?>" class="event_row_image" alt=""/>
		<?php } else {?>			
		<img src="<?php echo esc_url(plugins_url( 'public/img/UjxL9x0nwQ8.jpg', TANGLESEVENTS_PLUGIN_FILE )); ?>" class="event_row_image" alt=""/>
		<?php }?>
	</div>
</div>
