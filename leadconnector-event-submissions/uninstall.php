<?php
/**
 * Fired when the plugin is uninstalled (deleted) from WordPress.
 *
 * We intentionally do NOT delete any data. All content created by this plugin
 * (event_submissions posts, ev_location terms, post meta, featured images) remains
 * in the database so that it is not lost when the plugin is uninstalled.
 *
 * @package LeadConnector_Event_Submissions
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

// No cleanup: preserve all posts, taxonomies, meta, and options.
