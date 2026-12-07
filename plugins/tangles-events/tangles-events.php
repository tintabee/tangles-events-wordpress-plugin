<?php
/**
 * Plugin Name:       Tangles Events
 * Description:       The Tangles Events plugin fetches public event information from a Tangle Events community and renders as a calendar widget
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Tintabee Ltd
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       tangles-events
 *
 * @package           tangles-events
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TANGLESEVENTS_VERSION', '1.1.0' );
define( 'TANGLESEVENTS_PLUGIN_FILE', __FILE__ );
define( 'TANGLESEVENTS_API_URL', 'https://api.tanglesevents.com/api/directory/entry/' );
define( 'TANGLESEVENTS_API_EVENT_URL', 'https://api.tanglesevents.com/api/directory/public/event/' );
define( 'TANGLESEVENTS_SITE_EVENT_URL', 'https://www.tanglesevents.com/app/directory/event/' );
define( 'TANGLESEVENTS_EVENT_QUERY_VAR', 'tangles_event' );

include_once plugin_dir_path( __FILE__ ) . 'includes/formatters.php';
include_once plugin_dir_path( __FILE__ ) . 'includes/event.php';

class tangles_events_widget extends WP_Widget {

	function __construct() {
		parent::__construct(
			'tangles_events_widget',
			__( 'Tangles Events', 'tangles-events' ),
			array( 'description' => __( 'Displays public event information for a Tangles community', 'tangles-events' ) )
		);
	}

	public function widget( $args, $instance ) {
		wp_enqueue_style( 'tangles_events_widget_style' );
		if ( tanglesevents_public_key_is_valid( $instance ) ) {
			$tanglesevents_events = tanglesevents_fetch_community_events( $instance['public_key'] );
		} else {
			$tanglesevents_events = null;
		}
		$tanglesevents_show_description = true;
		if ( array_key_exists( 'before_widget', $args ) ) {
			echo wp_kses_post( $args['before_widget'] );
		}
		if ( tanglesevents_requested_event_key() && ! is_singular() && tanglesevents_claim_event_page() ) {
			echo tanglesevents_render_event_page( tanglesevents_public_key_is_valid( $instance ) ? array( $instance['public_key'] ) : array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
		} elseif ( ! empty( $instance['compact'] ) ) {
			include plugin_dir_path( __FILE__ ) . 'includes/event_list_compact.php';
		} else {
			include plugin_dir_path( __FILE__ ) . 'includes/event_list.php';
		}
		if ( array_key_exists( 'after_widget', $args ) ) {
			echo wp_kses_post( $args['after_widget'] );
		}
	}

	public function form( $instance ) {
		$public_key = isset( $instance['public_key'] ) ? $instance['public_key'] : '';
		$compact    = isset( $instance['compact'] ) ? $instance['compact'] : 'on';
		$status     = isset( $instance['status'] ) ? $instance['status'] : '';
		?>
		<p>
		<label for="<?php echo esc_attr( $this->get_field_id( 'public_key' ) ); ?>"><?php esc_html_e( 'Key:', 'tangles-events' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'public_key' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'public_key' ) ); ?>" type="text" value="<?php echo esc_attr( $public_key ); ?>" />
		</p>
		<p>
		<input class="checkbox" type="checkbox" <?php checked( $compact, 'on' ); ?> id="<?php echo esc_attr( $this->get_field_id( 'compact' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'compact' ) ); ?>" />
		<label for="<?php echo esc_attr( $this->get_field_id( 'compact' ) ); ?>"><?php esc_html_e( 'Compact view', 'tangles-events' ); ?></label>
		</p>
		<p><small class="tanglesevents_status"><?php echo esc_html( $status ); ?></small></p>
		<?php
	}

	public function update( $new_instance, $old_instance ) {
		$public_key = isset( $new_instance['public_key'] ) ? trim( wp_strip_all_tags( $new_instance['public_key'] ) ) : '';
		if ( strlen( $public_key ) === 9 ) {
			$community_name = tanglesevents_fetch_community_name( $public_key );
			$status         = empty( $community_name ) ? __( 'Error fetching community', 'tangles-events' ) : '';
		} else {
			$status         = __( 'Invalid community key', 'tangles-events' );
			$community_name = '';
		}
		$instance               = array();
		$instance['title']      = ! empty( $community_name ) ? sanitize_text_field( $community_name ) : '';
		$instance['public_key'] = sanitize_text_field( $public_key );
		$instance['compact']    = ! empty( $new_instance['compact'] ) ? 'on' : '';
		$instance['status']     = sanitize_text_field( $status );
		return $instance;
	}
}

/**
 * GET a Tangles Events API URL and decode the JSON body.
 *
 * @return mixed|null Decoded JSON, or null on any network, HTTP or decoding failure.
 */
function tanglesevents_api_get( $url ) {
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 5,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	return json_decode( wp_remote_retrieve_body( $response ) );
}

function tanglesevents_fetch_community_name( $public_key ) {
	$url  = TANGLESEVENTS_API_URL . rawurlencode( $public_key ) . '/?site=' . rawurlencode( get_site_url() );
	$json = tanglesevents_api_get( $url );
	return ( is_object( $json ) && isset( $json->name ) ) ? $json->name : '';
}

function tanglesevents_fetch_community_events( $public_key ) {
	$current_page = max( 1, (int) get_query_var( 'paged' ) );
	$cache_key    = 'tanglesevents_' . md5( $public_key . '|' . $current_page );
	$json         = get_transient( $cache_key );
	if ( false === $json ) {
		$url  = TANGLESEVENTS_API_URL . rawurlencode( $public_key ) . '/events/?page=' . $current_page;
		$json = tanglesevents_api_get( $url );
		// Failures are cached briefly too, so an unreachable API does not slow every page view.
		$ttl = null === $json ? MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS;
		set_transient( $cache_key, null === $json ? 'error' : $json, (int) apply_filters( 'tanglesevents_cache_ttl', $ttl, $json ) );
	}
	if ( 'error' === $json || ! is_object( $json ) ) {
		return null;
	}
	return tangles_events_parse_events( $json );
}

/**
 * Fetch one public event by its key.
 *
 * @param string   $event_key      The event's public key.
 * @param string[] $community_keys The community keys configured on this site. An event of any other community is refused.
 * @return object|null The event, with start_datetime and end_datetime set, or null when it is not available.
 */
function tanglesevents_fetch_event( $event_key, $community_keys ) {
	$cache_key = 'tanglesevents_event_' . md5( $event_key );
	$json      = get_transient( $cache_key );
	if ( false === $json ) {
		$json = tanglesevents_api_get( TANGLESEVENTS_API_EVENT_URL . rawurlencode( $event_key ) . '/' );
		$ttl  = null === $json ? MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS;
		set_transient( $cache_key, null === $json ? 'error' : $json, (int) apply_filters( 'tanglesevents_cache_ttl', $ttl, $json ) );
	}
	if ( ! is_object( $json ) || empty( $json->name ) || empty( $json->start_date ) || empty( $json->end_date ) ) {
		return null;
	}
	if ( empty( $json->community_key ) || ! in_array( $json->community_key, $community_keys, true ) ) {
		return null;
	}
	try {
		$json->start_datetime = new DateTime( $json->start_date );
		$json->end_datetime   = new DateTime( $json->end_date );
	} catch ( Exception $e ) {
		return null;
	}
	return $json;
}

/**
 * The event key requested in the URL, or '' when there is none or it is not a well formed key.
 */
function tanglesevents_requested_event_key() {
	$key = get_query_var( TANGLESEVENTS_EVENT_QUERY_VAR );
	return ( is_string( $key ) && preg_match( '/^[A-Z]{9}$/', $key ) ) ? $key : '';
}

/**
 * The URL of an event's page on this site: the current page with the event key added.
 */
function tanglesevents_event_url( $event_key ) {
	return add_query_arg( TANGLESEVENTS_EVENT_QUERY_VAR, rawurlencode( $event_key ), remove_query_arg( 'paged' ) );
}

/**
 * The event page is shown once per request: by the first block, else in the main content, else by a widget.
 *
 * @return bool True for the first caller only.
 */
function tanglesevents_claim_event_page() {
	static $claimed = false;
	if ( $claimed ) {
		return false;
	}
	$claimed = true;
	return true;
}

/**
 * The community keys of every Tangles Events widget on this site.
 */
function tanglesevents_widget_community_keys() {
	$keys      = array();
	$instances = get_option( 'widget_tangles_events_widget', array() );
	if ( is_array( $instances ) ) {
		foreach ( $instances as $instance ) {
			if ( is_array( $instance ) && tanglesevents_public_key_is_valid( $instance ) ) {
				$keys[] = $instance['public_key'];
			}
		}
	}
	return $keys;
}

/**
 * The community keys of every Tangles Events block in a list of parsed blocks, including nested ones.
 */
function tanglesevents_block_community_keys( $blocks ) {
	$keys = array();
	foreach ( $blocks as $block ) {
		if ( 'tangles-events-block/tangles-events' === $block['blockName'] && tanglesevents_public_key_is_valid( $block['attrs'] ) ) {
			$keys[] = $block['attrs']['public_key'];
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$keys = array_merge( $keys, tanglesevents_block_community_keys( $block['innerBlocks'] ) );
		}
	}
	return $keys;
}

/**
 * The event requested on the page or post being viewed, when it belongs to a community shown there.
 *
 * @return object|null The event, or null when no event is requested, this is not a single page, or it is not available.
 */
function tanglesevents_page_event() {
	static $resolved = false;
	static $event    = null;
	if ( ! did_action( 'wp' ) ) {
		return null;
	}
	if ( ! $resolved ) {
		$resolved = true;
		$key      = tanglesevents_requested_event_key();
		$post     = is_singular() ? get_queried_object() : null;
		if ( $key && $post instanceof WP_Post ) {
			$keys  = array_merge( tanglesevents_block_community_keys( parse_blocks( $post->post_content ) ), tanglesevents_widget_community_keys() );
			$event = tanglesevents_fetch_event( $key, $keys );
		}
	}
	return $event;
}

/**
 * Whether a post's featured image is being replaced by the requested event's, for the page being viewed only.
 */
function tanglesevents_replaces_thumbnail( $post ) {
	$post_id = $post instanceof WP_Post ? $post->ID : (int) $post;
	if ( is_admin() || ! did_action( 'wp' ) || ! is_singular() || ! $post_id || get_queried_object_id() !== $post_id ) {
		return false;
	}
	$event = tanglesevents_page_event();
	return null !== $event && ! empty( $event->featured );
}

/**
 * Records, and reports, that the theme has output the event's featured image, so the event page does not repeat it.
 */
function tanglesevents_thumbnail_shown( $shown = null ) {
	static $was_shown = false;
	if ( null !== $shown ) {
		$was_shown = $shown;
	}
	return $was_shown;
}

function tanglesevents_has_post_thumbnail( $has_thumbnail, $post ) {
	return tanglesevents_replaces_thumbnail( $post ) ? true : $has_thumbnail;
}
add_filter( 'has_post_thumbnail', 'tanglesevents_has_post_thumbnail', 10, 2 );

function tanglesevents_post_thumbnail_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
	if ( ! tanglesevents_replaces_thumbnail( $post_id ) ) {
		return $html;
	}
	$event = tanglesevents_page_event();
	$class = is_array( $size ) ? 'attachment-' . implode( 'x', $size ) : 'attachment-' . $size . ' size-' . $size;
	$attr  = wp_parse_args( $attr );
	if ( ! empty( $attr['class'] ) ) {
		$class .= ' ' . $attr['class'];
	}
	$style = ! empty( $attr['style'] ) ? ' style="' . esc_attr( $attr['style'] ) . '"' : '';
	tanglesevents_thumbnail_shown( true );
	return '<img src="' . esc_url( $event->featured ) . '" class="' . esc_attr( $class . ' wp-post-image' ) . '" alt="' . esc_attr( $event->name ) . '"' . $style . ' decoding="async" />';
}
add_filter( 'post_thumbnail_html', 'tanglesevents_post_thumbnail_html', 10, 5 );

function tanglesevents_post_thumbnail_url( $url, $post ) {
	if ( ! tanglesevents_replaces_thumbnail( $post ) ) {
		return $url;
	}
	tanglesevents_thumbnail_shown( true );
	return tanglesevents_page_event()->featured;
}
add_filter( 'post_thumbnail_url', 'tanglesevents_post_thumbnail_url', 10, 2 );

function tanglesevents_render_event_page( $community_keys, $tanglesevents_show_description = true, $tanglesevents_show_signup = true ) {
	wp_enqueue_style( 'tangles_events_widget_style' );
	$tanglesevents_event    = tanglesevents_fetch_event( tanglesevents_requested_event_key(), $community_keys );
	$tanglesevents_back_url = remove_query_arg( TANGLESEVENTS_EVENT_QUERY_VAR );
	ob_start();
	include plugin_dir_path( __FILE__ ) . 'includes/event_detail.php';
	return ob_get_clean();
}

function tanglesevents_query_vars( $vars ) {
	$vars[] = TANGLESEVENTS_EVENT_QUERY_VAR;
	return $vars;
}
add_filter( 'query_vars', 'tanglesevents_query_vars' );

// A widget's event links open in the main content of a page or post that has no Tangles Events block of its own.
function tanglesevents_the_content( $content ) {
	if ( ! tanglesevents_requested_event_key() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( has_block( 'tangles-events-block/tangles-events' ) || ! is_active_widget( false, false, 'tangles_events_widget' ) ) {
		return $content;
	}
	if ( ! tanglesevents_claim_event_page() ) {
		return $content;
	}
	return tanglesevents_render_event_page( tanglesevents_widget_community_keys() ) . $content;
}
add_filter( 'the_content', 'tanglesevents_the_content' );

// Search engines should index the page itself, not a copy of it for every event.
function tanglesevents_robots( $robots ) {
	if ( tanglesevents_requested_event_key() ) {
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'tanglesevents_robots' );

function tanglesevents_public_key_is_valid( $attributes ) {
	if ( ! isset( $attributes['public_key'] ) ) {
		return false;
	}
	if ( strlen( $attributes['public_key'] ) !== 9 ) {
		return false;
	}
	if ( isset( $attributes['status'] ) ) {
		return strlen( $attributes['status'] ) === 0;
	}
	return true;
}

// Render the block on the front end.
function tanglesevents_render_callback( $block_attributes, $content ) {
	wp_enqueue_style( 'tangles_events_widget_style' );
	if ( tanglesevents_requested_event_key() && tanglesevents_claim_event_page() ) {
		$show_event_description = ! isset( $block_attributes['show_event_description'] ) || $block_attributes['show_event_description'];
		$show_signup            = ! isset( $block_attributes['show_signup'] ) || $block_attributes['show_signup'];
		return tanglesevents_render_event_page( tanglesevents_public_key_is_valid( $block_attributes ) ? array( $block_attributes['public_key'] ) : array(), $show_event_description, $show_signup );
	}
	$tanglesevents_show_description = ! isset( $block_attributes['show_description'] ) || $block_attributes['show_description'];
	if ( tanglesevents_public_key_is_valid( $block_attributes ) ) {
		$tanglesevents_events = tanglesevents_fetch_community_events( $block_attributes['public_key'] );
	} else {
		$tanglesevents_events = null;
	}
	ob_start();
	include plugin_dir_path( __FILE__ ) . 'includes/event_list.php';
	return ob_get_clean();
}

// Register the block, its editor data and the shared front-end style.
function tanglesevents_block_init() {
	wp_register_style( 'tangles_events_widget_style', plugins_url( 'public/css/tangles_events_widget.css', __FILE__ ), array(), TANGLESEVENTS_VERSION );
	$block_type = register_block_type(
		__DIR__ . '/build',
		array(
			'render_callback' => 'tanglesevents_render_callback',
		)
	);
	if ( $block_type && ! empty( $block_type->editor_script_handles ) ) {
		$editor_handle = $block_type->editor_script_handles[0];
		wp_add_inline_script(
			$editor_handle,
			'var tanglesEventsEditor = ' . wp_json_encode( array( 'siteUrl' => get_site_url() ) ) . ';',
			'before'
		);
		wp_set_script_translations( $editor_handle, 'tangles-events' );
	}
}
add_action( 'init', 'tanglesevents_block_init' );

// Register the widget.
function tanglesevents_load_widget() {
	register_widget( 'tangles_events_widget' );
}
add_action( 'widgets_init', 'tanglesevents_load_widget' );
