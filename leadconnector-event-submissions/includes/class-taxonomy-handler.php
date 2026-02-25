<?php
/** Taxonomy Handler: assign ev_location (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Taxonomy_Handler {
	public function assign_region($post_id, $region) {
		if (empty($region)) {
			return;
		}
		wp_set_object_terms($post_id, sanitize_text_field(strtolower($region)), 'ev_location', false);
	}
}
