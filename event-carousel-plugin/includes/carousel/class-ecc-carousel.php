<?php
if (!defined('ABSPATH')) exit;

/**
 * Frontend carousel: shortcode, Swiper assets, and card output.
 */
class ECC_Carousel {

	/**
     * Registers shortcode and frontend asset hooks.
	 * @return void
	 */
    public function init() {
        add_shortcode('event_carousel', [$this, 'render']);
    }

    /**
     * Loads Swiper and plugin CSS/JS. Called only when shortcode is rendered.
     */
    private function enqueue() {
        $base = ECC_PLUGIN_URL;
        wp_enqueue_style('swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css');
        wp_enqueue_style('ecc-style', $base . 'assets/css/event-carousel-cards.css', [], '7.0');
        wp_enqueue_script('swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js', [], null, true);
        wp_enqueue_script('ecc-script', $base . 'assets/js/event-carousel-cards.js', ['swiper-js'], '7.0', true);
    }

    /**
     * Outputs the carousel HTML. Uses menu_order for card sequence.
     */
    public function render() {
        $this->enqueue();
        $q = new WP_Query([
            'post_type'      => 'ecc_event',
            'posts_per_page' => -1,
            'orderby'        => ['menu_order' => 'ASC', 'date' => 'ASC'],
        ]);

        ob_start();
        ?>
        <div class="swiper ecc-carousel">
            <div class="swiper-wrapper">
                <?php
                while ($q->have_posts()) {
                    $q->the_post();
                    $id = get_the_ID();
                    $date = get_post_meta($id, '_ecc_date', true);
                    $desc = get_post_meta($id, '_ecc_desc', true);
                    $cta_text = get_post_meta($id, '_ecc_cta_text', true);
                    $cta_link = get_post_meta($id, '_ecc_cta_link', true);
                    ?>
                    <div class="swiper-slide ecc-card">
                        <div class="ecc-image"><?php the_post_thumbnail('medium_large'); ?></div>
                        <div class="ecc-content">
                            <div class="ecc-date"><?php echo esc_html($date); ?></div>
                            <h3 class="ecc-title"><?php the_title(); ?></h3>
                            <p class="ecc-desc"><?php echo esc_html($desc); ?></p>
                            <?php if ($cta_text && $cta_link): ?>
                                <a class="ecc-btn" href="<?php echo esc_url($cta_link); ?>"><?php echo esc_html($cta_text); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
            <div class="swiper-pagination"></div>
        </div>
        <?php
        return ob_get_clean();
    }
}
