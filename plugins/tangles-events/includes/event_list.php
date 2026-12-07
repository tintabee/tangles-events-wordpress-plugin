<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div>
	<?php if ($tanglesevents_events != null && array_key_exists('live', $tanglesevents_events)) {?>
	<div class="mb-4">
		<h4 class="d-flex justify-content-between align-items-center mb-3">
			<span class="text-muted"><?php esc_html_e( 'LIVE', 'tangles-events' )?></span>
		</h4>
		<?php foreach ($tanglesevents_events['live'] as $tanglesevents_month => $tanglesevents_live) {?>
    		<div class="event_calendar_month_separator">
    			<?php echo esc_html(tangles_events_extract_month_year($tanglesevents_month)); ?>
    		</div>
    		<?php foreach ($tanglesevents_live as $tanglesevents_event) {?>
        		<div class="list-group mb-3">
    			<?php include( plugin_dir_path( __FILE__ ) . 'event_row.php'); ?>
        		</div>
    		<?php }
        } ?>
	</div>
	<?php }
	if ($tanglesevents_events != null && array_key_exists('upcoming', $tanglesevents_events)) {?>
	<div class="mb-4">
		<h4 class="d-flex justify-content-between align-items-center mb-3">
			<span class="text-muted"><?php esc_html_e( 'UPCOMING', 'tangles-events' )?></span>
		</h4>
		<?php foreach ($tanglesevents_events['upcoming'] as $tanglesevents_month => $tanglesevents_upcoming) {?>
    		<div class="event_calendar_month_separator">
    			<?php echo esc_html(tangles_events_extract_month_year($tanglesevents_month)); ?>
    		</div>
    		<?php foreach ($tanglesevents_upcoming as $tanglesevents_event) {?>
        		<div class="list-group mb-3">
        		<?php include( plugin_dir_path( __FILE__ ) . 'event_row.php'); ?>
        		</div>
			<?php }
        } ?>
	</div>
	<?php }
	if (($tanglesevents_events == null) || (!array_key_exists('live', $tanglesevents_events) && !array_key_exists('upcoming', $tanglesevents_events))) {?>
	<div>
		<p><?php esc_html_e( 'No events to display', 'tangles-events' )?></p>
	</div>
    <?php } else if (($tanglesevents_events != null) && array_key_exists('total', $tanglesevents_events)) { ?>
    <div>
        <?php $tanglesevents_args = array('total' => $tanglesevents_events['total']);
        echo wp_kses_post(paginate_links($tanglesevents_args)); ?>
    </div>
	<?php } ?>
</div>
