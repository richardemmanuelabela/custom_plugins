<?php
if (!defined('ABSPATH')) exit;

/**
 * Registers the ecc_event post type and ecc_category taxonomy.
 */
class ECC_Post_Type {

	/**
	 * Registers post type and taxonomy on init.
	 * @return void
	 */
    public function init() {
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'register_taxonomy']);
    }

	/**
	 * Registers the ecc_event custom post type.
	 * @return void
	 */
    public function register_post_type() {
        register_post_type('ecc_event', [
            'label'        => 'Event Cards',
            'public'       => false,
            'show_ui'      => true,
            'menu_icon'    => 'dashicons-calendar-alt',
            'hierarchical' => true,
            'supports'     => ['title', 'thumbnail'],
        ]);
    }

	/**
	 * Registers the ecc_category taxonomy for event cards.
	 * @return void
	 */
    public function register_taxonomy() {
        register_taxonomy('ecc_category', 'ecc_event', [
            'label'        => 'Carousel Categories',
            'public'      => false,
            'show_ui'     => true,
            'hierarchical' => true,
        ]);
    }
}
