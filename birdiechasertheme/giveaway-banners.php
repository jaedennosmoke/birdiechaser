<?php
/**
 * Gurdy's Golden Giveaway Banners
 * Pages: 738 (Banner 1) & 739 (Banner 2)
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

/**
 * Enqueue giveaway banner styles and fonts
 */
function bc_giveaway_banners_enqueue() {
    if (is_page(738) || is_page(739)) {
        // Google Fonts: Libre Baskerville + Outfit
        wp_enqueue_style(
            'bc-giveaway-fonts',
            'https://fonts.googleapis.com/css2?family=Libre+Baskerville:wght@400;700&family=Outfit:wght@300;400;500;600;700&display=swap',
            array(),
            null
        );

        // Giveaway banner styles
        wp_enqueue_style(
            'bc-giveaway-banners',
            get_stylesheet_directory_uri() . '/css/giveaway-banners.css',
            array('bc-giveaway-fonts'),
            '1.0.1'
        );
    }
}
add_action('wp_enqueue_scripts', 'bc_giveaway_banners_enqueue');

/**
 * Hide page titles on giveaway banner pages
 */
add_filter('generate_show_title', function($show) {
    if (is_page(738) || is_page(739)) {
        return false;
    }
    return $show;
}, 50);

add_filter('generate_show_entry_header', function($show) {
    if (is_page(738) || is_page(739)) {
        return false;
    }
    return $show;
}, 50);

add_filter('generate_entry_title_output', function($output) {
    if (is_page(738) || is_page(739)) {
        return '';
    }
    return $output;
}, 50);

/**
 * Filter page content to inject banner HTML
 */
function bc_giveaway_banner_content($content) {
    if (!is_page(738) && !is_page(739)) {
        return $content;
    }

    ob_start();

    if (is_page(738)) {
        bc_render_banner_1();
    } elseif (is_page(739)) {
        bc_render_banner_2();
    }

    $banner_html = ob_get_clean();
    return $banner_html;
}
add_filter('the_content', 'bc_giveaway_banner_content');

/**
 * Banner 1 - Page 738
 * Simple golden scroll with short copy
 */
function bc_render_banner_1() {
    $rules_url = 'https://birdiechaser.com/gurdys-golden-giveaway-official-rules/';
    ?>
    <div class="giveaway-banner banner-1">
        <div class="banner-1__top">
            <img src="https://birdiechaser.com/wp-content/uploads/2026/02/Giveaway-banner-1_2026-02-09-top.png" alt="Gurdy's Golden Giveaway" />
        </div>
        <div class="banner-1__body">
            <img class="banner-1__body-bg" src="https://birdiechaser.com/wp-content/uploads/2026/02/Giveaway-banner-1_2026-02-09-content-area.png" alt="" />
            <div class="banner-1__content">
                <h2 class="banner-1__headline">$10,000 on the line</h2>
                <p>Yes, it's real.</p>
                <p>No, it's not store credit.</p>
                <p>Yes, we checked again.</p>
                <p class="banner-1__tagline">Catch Gurdy. Catch the Birdie.</p>
                <a href="<?php echo esc_url($rules_url); ?>" class="banner-1__rules-link" target="_blank" rel="noopener noreferrer">Gurdy's Legalese (click here)</a>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Banner 2 - Page 739
 * Golden scroll with Gurdy, scrollable text, sticky link
 */
function bc_render_banner_2() {
    $rules_url = 'https://birdiechaser.com/gurdys-golden-giveaway-official-rules/';
    ?>
    <div class="giveaway-banner banner-2">
        <!-- Desktop Layout -->
        <div class="banner-2__desktop">
            <div class="banner-2__top">
                <img src="https://birdiechaser.com/wp-content/uploads/2026/02/Giveaway-banner-2-top.png" alt="Gurdy's Golden Giveaway" />
            </div>
            <div class="banner-2__body">
                <img class="banner-2__body-bg" src="https://birdiechaser.com/wp-content/uploads/2026/02/giveaway-banner-2-content-area.png" alt="" />
                <div class="banner-2__scroll-area">
                    <div class="banner-2__copy">
                        <h2 class="banner-2__intro">It's a tee-utiful day in the neighbordhood.</h2>
                        <p>Gurdy says to throw caution to the fairway and just do it.</p>

                        <p>Welcome to <strong>Gurdy's Golden Giveaway</strong> - where one lucky entrant will be selected to receive <strong>$10,000</strong>, and everyone else gets to say:</p>

                        <p class="banner-2__quote">"Wow... I should've entered."</p>

                        <p class="banner-2__highlight">One prize. Locked in. Gurdy's Word.</p>
                        <h2 class="banner-2__headline">$10,000 on the line.</h2>
                        <p>Yes, it's real.</p>
                        <p>No, it's not store credit.</p>

                        <p>Each household can receive up to two (2) total entries per Golden Giveaway. That's the limit. We checked. Gurdy double-checked. After that, Gurdy says: <em>"Nice try."</em></p>

                        <p class="banner-2__subhead">How to enter:</p>
                        <ul>
                            <li>Make a qualifying purchase, or</li>
                            <li>Use the free mail-in entry option</li>
                        </ul>
                        <p>Both count the same. Because fairness matters. And because lawyers. Because $10,000 is just sitting there waiting.</p>

                        <p class="banner-2__cta">Why not you?</p>
                    </div>
                </div>
                <div class="banner-2__sticky-link">
                    <a href="<?php echo esc_url($rules_url); ?>" target="_blank" rel="noopener noreferrer">Official rules</a>
                </div>
            </div>
            <div class="banner-2__gurdy">
                <img src="https://birdiechaser.com/wp-content/uploads/2026/02/giveaway-banner-2-gurdy.png" alt="Gurdy" />
            </div>
        </div>

        <!-- Mobile Layout -->
        <div class="banner-2__mobile">
            <div class="banner-2__top">
                <img src="https://birdiechaser.com/wp-content/uploads/2026/02/Giveaway-banner-mobile-top.png" alt="Gurdy's Golden Giveaway" />
            </div>
            <div class="banner-2__body">
                <img class="banner-2__body-bg" src="https://birdiechaser.com/wp-content/uploads/2026/02/Giveaway-banner-mobile-content-area.png" alt="" />
                <div class="banner-2__scroll-area">
                    <div class="banner-2__copy">
                        <h2 class="banner-2__intro">It's a tee-utiful day in the neighbordhood.</h2>
                        <p>Gurdy says to throw caution to the fairway and just do it.</p>

                        <p>Welcome to <strong>Gurdy's Golden Giveaway</strong> - where one lucky entrant will be selected to receive <strong>$10,000</strong>, and everyone else gets to say:</p>

                        <p class="banner-2__quote">"Wow... I should've entered."</p>

                        <p class="banner-2__highlight">One prize. Locked in. Gurdy's Word.</p>
                        <h2 class="banner-2__headline">$10,000 on the line.</h2>
                        <p>Yes, it's real.</p>
                        <p>No, it's not store credit.</p>

                        <p>Each household can receive up to two (2) total entries per Golden Giveaway. That's the limit. We checked. Gurdy double-checked. After that, Gurdy says: <em>"Nice try."</em></p>

                        <p class="banner-2__subhead">How to enter:</p>
                        <ul>
                            <li>Make a qualifying purchase, or</li>
                            <li>Use the free mail-in entry option</li>
                        </ul>
                        <p>Both count the same. Because fairness matters. And because lawyers. Because $10,000 is just sitting there waiting.</p>

                        <p class="banner-2__cta">Why not you?</p>
                    </div>
                </div>
                <div class="banner-2__sticky-link">
                    <a href="<?php echo esc_url($rules_url); ?>" target="_blank" rel="noopener noreferrer">Official rules</a>
                </div>
            </div>
            <div class="banner-2__gurdy banner-2__gurdy--mobile">
                <img src="https://birdiechaser.com/wp-content/uploads/2026/02/giveaway-banner-2-gurdy.png" alt="Gurdy" />
            </div>
        </div>
    </div>
    <?php
}