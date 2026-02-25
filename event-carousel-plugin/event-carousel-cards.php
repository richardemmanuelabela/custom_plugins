<?php
/**
 * Plugin Name: Event Carousel Cards Pro UI
 * Description: Production-ready carousel with full UI, drag-drop sorting, duplicate, arrows, dots, and styling.
 * Version: 7.0
 */

if (!defined('ABSPATH')) exit;

define('ECC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ECC_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once ECC_PLUGIN_PATH . 'includes/post-type/class-ecc-post-type.php';
require_once ECC_PLUGIN_PATH . 'includes/meta/class-ecc-meta.php';
require_once ECC_PLUGIN_PATH . 'includes/admin/class-ecc-admin.php';
require_once ECC_PLUGIN_PATH . 'includes/carousel/class-ecc-carousel.php';

/**
 * Bootstrap loader. Registers and initializes all plugin modules.
 */
class ECC_Plugin {

    /**
     * Loads and initializes post type, meta, admin, and carousel modules.
     */
    public function __construct() {
        (new ECC_Post_Type())->init();
        (new ECC_Meta())->init();
        (new ECC_Admin())->init();
        (new ECC_Carousel())->init();
    }
}

new ECC_Plugin();
