/**
 * The block is dynamic: tanglesevents_render_callback() renders it on the server,
 * so nothing is saved to post content.
 *
 * @return {null} Nothing to save.
 */
export default function save() {
	return null;
}
