<?php
if (!defined('ABSPATH')) exit;

/**
 * Manages event meta fields: date, description, CTA text and link.
 */
class ECC_Meta {

    private static $fields = ['_ecc_date' => 'ecc_date', '_ecc_desc' => 'ecc_desc', '_ecc_cta_text' => 'ecc_cta_text', '_ecc_cta_link' => 'ecc_cta_link'];

	/**
     * Registers meta box and save hooks.
	 * @return void
	 */
    public function init() {
        add_action('add_meta_boxes', [$this, 'add_meta_box']);
        add_action('save_post', [$this, 'save']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    /**
     * Loads datepicker on the ecc_event add/edit screen only.
     */
    public function enqueue($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'])) return;

        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'ecc_event') return;

        wp_enqueue_style('jquery-ui-datepicker', 'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css', [], '1.13.2');
        wp_enqueue_script('jquery-ui-datepicker');
        wp_add_inline_script('jquery-ui-datepicker', "jQuery(function($){ $('#ecc_date').datepicker({dateFormat:'yy-mm-dd'}); });");
    }

    /**
     * Adds the Event Details meta box to the event edit screen.
     */
    public function add_meta_box() {
        add_meta_box('ecc_fields', 'Event Details', [$this, 'render'], 'ecc_event');
    }

	/**
     * Outputs the meta box form fields.
	 * @param $post
	 * @return void
	 */
    public function render($post) {
        $date = get_post_meta($post->ID, '_ecc_date', true);
        $desc = get_post_meta($post->ID, '_ecc_desc', true);
        $cta_text = get_post_meta($post->ID, '_ecc_cta_text', true);
        $cta_link = get_post_meta($post->ID, '_ecc_cta_link', true);
        ?>
        <p><strong>Date</strong><br>
        <input type="text" name="ecc_date" id="ecc_date" class="ecc-date-picker" value="<?php echo esc_attr($date); ?>" autocomplete="off"></p>

        <p><strong>Description</strong><br>
        <textarea name="ecc_desc" style="width:100%;"><?php echo esc_textarea($desc); ?></textarea></p>

        <p><strong>CTA Text</strong><br>
        <input type="text" name="ecc_cta_text" value="<?php echo esc_attr($cta_text); ?>"></p>

        <p><strong>CTA Link</strong><br>
        <input type="url" name="ecc_cta_link" value="<?php echo esc_attr($cta_link); ?>"></p>
        <?php
    }

	/**
     * Sanitizes and saves meta values when the post is saved.
	 * @param $post_id
	 * @return void
	 */
    public function save($post_id) {
        if (get_post_type($post_id) !== 'ecc_event') return;

        foreach (self::$fields as $meta => $field) {
            if (!isset($_POST[$field])) continue;

            $value = $_POST[$field];
            $value = ($meta === '_ecc_cta_link') ? esc_url_raw($value) : sanitize_text_field($value);
            update_post_meta($post_id, $meta, $value);
        }
    }

	/**
     * Returns all meta keys used by event cards. Used by duplicate functionality.
	 * @return int[]|string[]
	 */
    public static function get_meta_keys() {
        return array_keys(self::$fields);
    }
}
