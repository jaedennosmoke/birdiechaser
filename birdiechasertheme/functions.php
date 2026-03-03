<?php
/**
 * Birdie Chaser Theme Functions
 * Child theme for GeneratePress
 * 
 * Streamlined for iframe performance within 3D OpenGL experience
 * All CSS/JS moved to separate files with conditional loading
 * 
 * @package BirdieChaser
 * @since 2.0.0
 */

defined('ABSPATH') || exit;

// Theme version for cache busting (change to time() for development)
define('BC_VERSION', '2.0.0');

/**
 * ==========================================================
 * ASSET ENQUEUING - Conditional Loading for Performance
 * ==========================================================
 */
function bc_enqueue_assets() {
    $theme_uri = get_stylesheet_directory_uri();
    
    // Base styles (always loaded)
    // Depend on GeneratePress parent style if available
    $base_deps = array();
    if (wp_style_is('generate-style', 'registered')) {
        $base_deps[] = 'generate-style';
    }
    
    wp_enqueue_style(
        'birdiechaser-base',
        get_stylesheet_uri(),
        $base_deps,
        BC_VERSION
    );
    
    // WooCommerce styles (WooCommerce pages only)
    if (bc_is_woocommerce_page()) {
        // Build dependencies array - only include woocommerce-general if it's registered
        $woo_deps = array('birdiechaser-base');
        if (wp_style_is('woocommerce-general', 'registered')) {
            $woo_deps[] = 'woocommerce-general';
        }
        
        wp_enqueue_style(
            'birdiechaser-woocommerce',
            $theme_uri . '/css/woocommerce.css',
            $woo_deps,
            BC_VERSION
        );
    }
    
    // Account styles (Ultimate Member & WooCommerce account pages)
    if (bc_is_account_page()) {
        wp_enqueue_style(
            'birdiechaser-account',
            $theme_uri . '/css/account.css',
            array('birdiechaser-base'),
            BC_VERSION
        );
    }
    
    
    // Maps styles (Gurdy map page only - page ID 527)
  if (is_page(527)) {
      wp_enqueue_style(
          'birdiechaser-maps',
          $theme_uri . '/css/maps.css',
          array('birdiechaser-base'),
          time()
      );

      wp_enqueue_script(
          'birdiechaser-gurdy-map',
          $theme_uri . '/js/gurdy-map.js',
          array('jquery'),
          time(),
          true
      );
  }
    
    // Cart badges script (cart page only)
    if (class_exists('WooCommerce') && is_cart()) {
        wp_enqueue_script(
            'birdiechaser-cart-badges',
            $theme_uri . '/js/cart-badges.js',
            array('jquery'),
            BC_VERSION,
            true
        );
    }
    
    // Contact Form 7 styles (pages with CF7 forms only)
    if (bc_has_cf7_form()) {
        wp_enqueue_style(
            'birdiechaser-forms',
            $theme_uri . '/css/forms.css',
            array('birdiechaser-base'),
            BC_VERSION
        );
    }
    
    // QR Landing Pages styles (Scan and Found pages)
    if (is_page(array(610, 613))) {
        wp_enqueue_style(
            'birdiechaser-qr-landing',
            $theme_uri . '/css/qr-landing-pages.css',
            array('birdiechaser-base'),
            BC_VERSION
        );
    }
}
add_action('wp_enqueue_scripts', 'bc_enqueue_assets', 100);

/**
 * Conditional Helper Functions
 */
function bc_is_woocommerce_page() {
    if (!class_exists('WooCommerce')) {
        return false;
    }
    return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
}

function bc_is_account_page() {
    // WooCommerce account page
    if (function_exists('is_account_page') && is_account_page()) {
        return true;
    }
    // Auth pages by slug
    if (is_page(array('login', 'register', 'account', 'password-reset'))) {
        return true;
    }
    // Auth/Account pages by ID (iframe safety pages)
    if (is_page(array(65, 66, 69, 70))) {
        return true;
    }
    return false;
}

function bc_has_cf7_form() {
    // Check if Contact Form 7 plugin is active
    if (!class_exists('WPCF7')) {
        return false;
    }
    
    // Always load on Gurdy scan/found pages (dynamic URL routing)
    if (is_page('scan') || is_page('found')) {
        return true;
    }
    
    // Check if current post/page contains CF7 shortcode
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'contact-form-7')) {
        return true;
    }
    
    // Also check for CF7 block (Gutenberg)
    if (is_a($post, 'WP_Post') && has_block('contact-form-7/contact-form-selector', $post)) {
        return true;
    }
    
    return false;
}



/**
 * ==========================================================
 * GENERATEPRESS - REMOVE HEADER/FOOTER FOR 3D EXPERIENCE
 * ==========================================================
 */
add_action('wp', function() {
    remove_action('generate_header', 'generate_construct_header');
    remove_action('generate_footer', 'generate_construct_footer');
    remove_action('generate_footer', 'generate_construct_footer_widgets', 5);
});

/**
 * ==========================================================
 * HIDE DEFAULT PAGE TITLES - Only on Cart/Checkout/Account/Map
 * Shop archives and single products keep their titles
 * ==========================================================
 */

// Remove GeneratePress page title on Cart/Checkout/Account/Map only
add_filter('generate_show_title', function($show) {
    // Hide on Gurdy Map page
    if (is_page(527)) {
        return false;
    }
    
    if (class_exists('WooCommerce')) {
        // Only hide on cart, checkout, account - NOT shop or products
        if (is_cart() || is_checkout() || is_account_page()) {
            return false;
        }
    }
    return $show;
});

// Keep WooCommerce shop/archive page title visible
// add_filter('woocommerce_show_page_title', '__return_false'); // REMOVED - we want shop title

// Remove the default page title from Cart/Checkout/Account pages only
add_filter('the_title', function($title, $id = null) {
    if (!$id) return $title;
    if (is_admin()) return $title;
    
    // Only hide in the main content area, not in menus/widgets
    if (!in_the_loop()) return $title;
    
    // Hide Gurdy Map page title
    if ($id == 527 && is_page(527)) {
        return '';
    }
    
    if (class_exists('WooCommerce')) {
        // Hide cart page title
        if ($id == wc_get_page_id('cart') && is_cart()) {
            return '';
        }
        // Hide checkout page title
        if ($id == wc_get_page_id('checkout') && is_checkout()) {
            return '';
        }
        // Hide my account page title
        if ($id == wc_get_page_id('myaccount') && is_account_page()) {
            return '';
        }
    }
    
    return $title;
}, 10, 2);

// Remove GeneratePress entry header on Cart/Checkout/Account/Map only
add_action('wp', function() {
    // Hide on Gurdy Map page
    if (is_page(527)) {
        remove_action('generate_before_content', 'generate_featured_page_header_inside_single', 10);
        add_filter('generate_show_entry_header', '__return_false');
    }
    
    if (class_exists('WooCommerce')) {
        // Only on cart, checkout, account - NOT shop or single products
        if (is_cart() || is_checkout() || is_account_page()) {
            remove_action('generate_before_content', 'generate_featured_page_header_inside_single', 10);
            add_filter('generate_show_entry_header', '__return_false');
        }
    }
}, 20);

// Remove the entry-title element on Cart/Checkout/Account/Map only
add_filter('generate_entry_title_output', function($output) {
    // Hide on Gurdy Map page
    if (is_page(527)) {
        return '';
    }
    
    if (class_exists('WooCommerce')) {
        if (is_cart() || is_checkout() || is_account_page()) {
            return '';
        }
    }
    return $output;
});

/**
 * ==========================================================
 * WOOCOMMERCE OPTIMIZATION
 * ==========================================================
 */

// Dequeue unnecessary WooCommerce scripts on non-shop pages
add_action('wp_enqueue_scripts', function() {
    if (!is_woocommerce() && !is_cart() && !is_checkout() && !is_account_page()) {
        wp_dequeue_script('wc-cart-fragments');
    }
}, 999);

/**
 * Change Shop page title to "Birdie Chaser Pro Shop"
 * Works with both WooCommerce and GeneratePress
 */
add_filter('woocommerce_page_title', function($title) {
    if (is_shop()) {
        return 'Birdie Chaser Pro Shop';
    }
    return $title;
});

// Also filter GeneratePress archive title
add_filter('get_the_archive_title', function($title) {
    if (is_shop()) {
        return 'Birdie Chaser Pro Shop';
    }
    return $title;
});

// Filter the actual page title for shop page
add_filter('the_title', function($title, $id) {
    if (!is_admin() && is_shop() && $id == wc_get_page_id('shop')) {
        return 'Birdie Chaser Pro Shop';
    }
    return $title;
}, 10, 2);

/**
 * Add subheading under Shop title
 */
add_action('woocommerce_archive_description', function() {
    if (is_shop()) {
        echo '<h2 class="bc-shop-tagline">Catch Gurdy. Catch the Birdie.</h2>';
    }
}, 5);

// Add page title to Cart page with Return to Shop link
add_action('woocommerce_before_cart', function() {
    $shop_url = get_permalink(wc_get_page_id('shop'));
    echo '<a href="' . esc_url($shop_url) . '" class="bc-return-link">← Return to Shop</a>';
    echo '<h1 class="bc-page-title">Cart</h1>';
}, 5);

// Add cart icon to WooCommerce pages (shop archive only)
add_action('woocommerce_before_main_content', function() {
    if (!is_shop() && !is_product_category() && !is_product_tag()) {
        return;
    }
    
    $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $cart_url = wc_get_cart_url();
    
    echo '<a href="' . esc_url($cart_url) . '" class="bc-cart-icon">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>';
    if ($cart_count > 0) {
        echo '<span class="bc-cart-count">' . $cart_count . '</span>';
    }
    echo '</a>';
}, 5);

// Force WooCommerce to respect our custom button classes
add_filter('woocommerce_loop_add_to_cart_args', function($args, $product) {
    $args['class'] .= ' birdiechaser-button';
    return $args;
}, 10, 2);

/**
 * Auto-select single variations (like "OS" only products)
 */
add_action('woocommerce_before_single_product', function() {
    global $product;
    
    if (!$product || !$product->is_type('variable')) {
        return;
    }
    
    $available_variations = $product->get_available_variations();
    
    if (count($available_variations) === 1) {
        $variation = $available_variations[0];
        $variation_id = $variation['variation_id'];
        $attributes = $variation['attributes'];
        
        add_filter('body_class', function($classes) {
            $classes[] = 'single-variation-product';
            return $classes;
        });
        
        // Inline JS for auto-selection (requires PHP variables)
        add_action('wp_footer', function() use ($attributes, $variation_id) {
            ?>
            <script>
                jQuery(document).ready(function($) {
                    var $form = $('form.variations_form');
                    if ($form.length) {
                        <?php foreach ($attributes as $attr_name => $attr_value) : ?>
                        $form.find('select[name="<?php echo esc_js($attr_name); ?>"]').val('<?php echo esc_js($attr_value); ?>').trigger('change');
                        <?php endforeach; ?>
                        $form.trigger('check_variations');
                        $form.trigger('woocommerce_variation_select_change');
                        setTimeout(function() {
                            $('.variable-item:only-child').addClass('selected').trigger('click');
                            $form.find('.variation_id').val('<?php echo esc_js($variation_id); ?>');
                        }, 100);
                    }
                });
            </script>
            <?php
        });
    }
});

// Set default variation attributes for single-variation products
add_filter('woocommerce_product_default_attributes', function($defaults, $product) {
    if ($product->is_type('variable')) {
        $variations = $product->get_available_variations();
        if (count($variations) === 1) {
            $variation = $variations[0];
            foreach ($variation['attributes'] as $attr => $value) {
                $attr_name = str_replace('attribute_', '', $attr);
                $defaults[$attr_name] = $value;
            }
        }
    }
    return $defaults;
}, 10, 2);

/**
 * Display ACF Highlight field on single product page
 */
add_action('woocommerce_single_product_summary', function() {
    if (function_exists('get_field')) {
        $highlight = get_field('highlight');
        if ($highlight && !empty($highlight)) {
            $highlight = wp_strip_all_tags($highlight);
            echo '<div class="bc-product-highlight">';
            echo '<p>' . esc_html($highlight) . '</p>';
            echo '</div>';
        }
    }
}, 35);

/**
 * Display ACF Vendor above product title (14px)
 */
add_action('woocommerce_single_product_summary', function() {
    if (!function_exists('get_field')) return;
    
    $vendor = get_field('vendor');
    if (!empty($vendor)) {
        echo '<p class="bc-product-vendor">' . esc_html($vendor) . '</p>';
    }
}, 4);

/**
 * Display ACF Style field above Category in product meta
 */
add_action('woocommerce_product_meta_start', function() {
    if (!function_exists('get_field')) return;
    
    $style = get_field('style');
    if (!empty($style)) {
        echo '<span class="bc-product-style">Style: ' . esc_html($style) . '</span>';
    }
});

/**
 * Add product details (Warehouse Location, Time to Ship, Safety Notice) under Description tab
 */
add_filter('woocommerce_product_tabs', function($tabs) {
    // Override the description tab callback to append product details
    if (isset($tabs['description'])) {
        $original_callback = $tabs['description']['callback'];
        $tabs['description']['callback'] = function() use ($original_callback) {
            // Render the original description
            call_user_func($original_callback);
            
            if (!function_exists('get_field')) return;
            
            global $product;
            $product_id = $product ? $product->get_id() : get_the_ID();
            
            $warehouse = get_field('warehouse_location', $product_id);
            $ship_time = get_field('time_to_ship', $product_id);
            $care      = get_field('care_instructions', $product_id);
            $safety    = get_field('safety_notice', $product_id);
            
            // Only render section if at least one field has data
            if (!empty($warehouse) || !empty($ship_time) || !empty($care) || !empty($safety)) {
                echo '<div class="bc-product-details">';
                echo '<h2>PRODUCT DETAILS</h2>';
                
                if (!empty($warehouse)) {
                    echo '<div class="bc-detail-row">';
                    echo '<strong>Warehouse Location:</strong> ' . esc_html($warehouse);
                    echo '</div>';
                }
                
                if (!empty($ship_time)) {
                    echo '<div class="bc-detail-row">';
                    echo '<strong>Time to Ship:</strong> ' . esc_html($ship_time);
                    echo '</div>';
                }
                
                if (!empty($care)) {
                    echo '<div class="bc-detail-row">';
                    echo '<strong>Care Instructions:</strong> ' . wp_kses_post($care);
                    echo '</div>';
                }
                
                if (!empty($safety)) {
                    echo '<div class="bc-detail-row">';
                    echo '<strong>Safety Notice:</strong> ' . wp_kses_post($safety);
                    echo '</div>';
                }
                
                echo '</div>';
            }
        };
    }
    
    return $tabs;
}, 20);

/**
 * Add Return Policy tab to single product page
 */
add_filter('woocommerce_product_tabs', function($tabs) {
    if (!function_exists('get_field')) return $tabs;
    
    global $product;
    if (!$product) return $tabs;
    
    $product_id = $product->get_id();
    $return_policy = get_field('return_policy', $product_id);
    
    if (!empty($return_policy)) {
        $tabs['return_policy'] = array(
            'title'    => 'Return Policy',
            'priority' => 25,
            'callback' => function() use ($product_id) {
                $return_policy = get_field('return_policy', $product_id);
                echo '<h2>RETURN POLICY</h2>';
                echo '<div class="bc-return-policy-content">' . wp_kses_post($return_policy) . '</div>';
            }
        );
    }
    
    return $tabs;
}, 10);

/**
 * Change WooCommerce text strings
 */
add_filter('gettext', function($translated_text, $text, $domain) {
    if ($domain === 'woocommerce') {
        if ($text === 'You may also like&hellip;') {
            return 'Frequently bought together';
        }
        if ($text === 'You may be interested in&hellip;') {
            return 'You almost forgot...';
        }
    }
    return $translated_text;
}, 10, 3);

// Cross-sells configuration
add_filter('woocommerce_cross_sells_total', function() { return 4; });
add_filter('woocommerce_cross_sells_columns', function() { return 2; });

/**
 * Display ACF Tagline field on shop/archive
 */
add_action('woocommerce_after_shop_loop_item_title', function() {
    global $product;
    
    if (!function_exists('get_field')) {
        return;
    }
    
    $product_id = $product->get_id();
    $tagline = get_field('tagline', $product_id);
    
    if (empty($tagline)) {
        $marketing = get_field('product_marketing', $product_id);
        if (is_array($marketing) && isset($marketing['tagline'])) {
            $tagline = $marketing['tagline'];
        }
    }
    
    if (empty($tagline)) {
        $tagline = get_field('Tagline', $product_id);
    }
    
    if ($tagline && !empty($tagline)) {
        $tagline = wp_strip_all_tags($tagline);
        echo '<p class="bc-product-tagline">' . esc_html($tagline) . '</p>';
    }
}, 5);

/**
 * Add Materials tab to single product page
 */
add_filter('woocommerce_product_tabs', function($tabs) {
    global $product;
    
    if (!function_exists('get_field') || !$product) {
        return $tabs;
    }
    
    $product_id = $product->get_id();
    $materials = get_field('materials', $product_id);
    
    if (empty($materials)) {
        $materials = get_field('Materials', $product_id);
    }
    
    if ($materials && !empty($materials)) {
        $tabs['materials'] = array(
            'title'    => 'Materials',
            'priority' => 15,
            'callback' => function() use ($product_id) {
                $materials = get_field('materials', $product_id);
                if (empty($materials)) {
                    $materials = get_field('Materials', $product_id);
                }
                echo '<h2>MATERIALS</h2>';
                echo '<div class="bc-materials-content">' . wp_kses_post($materials) . '</div>';
            }
        );
    }
    
    return $tabs;
});

// Optimize WooCommerce image sizes for iframe display
add_filter('woocommerce_get_image_size_thumbnail', function($size) {
    return ['width' => 400, 'height' => 400, 'crop' => 1];
});

add_filter('woocommerce_get_image_size_single', function($size) {
    return ['width' => 800, 'height' => 800, 'crop' => 1];
});

// Disable WooCommerce zoom (conflicts with iframe scrolling)
add_action('after_setup_theme', function() {
    remove_theme_support('wc-product-gallery-zoom');
}, 100);

// Disable WooCommerce redirects in iframe context
add_filter('woocommerce_add_to_cart_redirect', function($url) {
    if (isset($_GET['iframe'])) {
        return false;
    }
    return $url;
});

add_filter('woocommerce_login_redirect', function($redirect, $user) {
    if (isset($_GET['iframe'])) {
        return add_query_arg('iframe', '1', wc_get_page_permalink('myaccount'));
    }
    return $redirect;
}, 10, 2);

/**
 * ==========================================================
 * 3D SITE IFRAME INTEGRATION - REST API & AUTHENTICATION
 * ==========================================================
 */

// Custom REST endpoints
add_action('rest_api_init', function () {
    register_rest_route('custom/v1', '/user-status', [
        'methods' => 'GET',
        'callback' => function () {
            if (is_user_logged_in()) {
                $user = wp_get_current_user();
                return [
                    'logged_in' => true,
                    'user' => [
                        'id' => $user->ID,
                        'name' => $user->display_name,
                        'email' => $user->user_email,
                        'username' => $user->user_login,
                    ],
                ];
            }
            return ['logged_in' => false];
        },
        'permission_callback' => '__return_true'
    ]);
    
    register_rest_route('custom/v1', '/shop-status', [
        'methods' => 'GET',
        'callback' => function () {
            return [
                'woocommerce_active' => class_exists('WooCommerce'),
                'shop_url' => get_permalink(wc_get_page_id('shop')),
                'currency' => get_woocommerce_currency(),
                'currency_symbol' => get_woocommerce_currency_symbol(),
            ];
        },
        'permission_callback' => '__return_true'
    ]);
});

// Bypass nonce validation for same-origin /3d-site/ requests
add_filter('rest_authentication_errors', function($result) {
    if (!empty($result)) {
        return $result;
    }
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    if (strpos($referer, '/3d-site/') !== false) {
        return true;
    }
    return $result;
}, 9);

// Configure CORS for subdirectory requests
add_action('rest_api_init', function() {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function($value) {
        header('Access-Control-Allow-Origin: ' . home_url());
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        return $value;
    });
}, 15);

// Remove X-Frame-Options to enable iframe embedding
add_action('send_headers', function() {
    header_remove('X-Frame-Options');
});

/**
 * PostMessage integration for iframe pages
 */
add_action('wp_footer', function() {
    // Ultimate Member pages
    if (is_page(['login', 'register', 'account', 'password-reset'])) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var isInIframe = (window.parent !== window);
            $(document).on('um_submit_form_success', function(e, form) {
                if (!isInIframe) return;
                var formMode = form.attr('data-mode');
                if (formMode === 'login') {
                    window.parent.postMessage({ type: 'LOGIN_SUCCESS' }, '*');
                } else if (formMode === 'register') {
                    window.parent.postMessage({ type: 'REGISTER_SUCCESS' }, '*');
                }
            });
            $(document).on('um_reset_password_process', function(e, data) {
                if (isInIframe) {
                    window.parent.postMessage({ type: 'PASSWORD_RESET_SENT' }, '*');
                }
            });
        });
        </script>
        <?php
    }
    
    // WooCommerce pages
    if (is_shop() || is_product_category() || is_product()) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var isInIframe = (window.parent !== window);
            if (!isInIframe) return;
            $(document).on('added_to_cart', function(e, fragments, cart_hash, button) {
                var productName = button.closest('.product').find('.woocommerce-loop-product__title').text() || 
                                 button.attr('aria-label') || 'Product';
                window.parent.postMessage({
                    type: 'PRODUCT_ADDED',
                    product: { name: productName, id: button.data('product_id') }
                }, '*');
            });
            $(document).on('wc_fragments_refreshed', function() {
                var cartCount = $('.cart-contents .count').text() || '0';
                cartCount = parseInt(cartCount.replace(/[^0-9]/g, '')) || 0;
                window.parent.postMessage({ type: 'CART_UPDATED', itemCount: cartCount }, '*');
            });
        });
        </script>
        <?php
    }
    
    // Gurdy's Games page
    if (is_page('gurdy-games')) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var isInIframe = (window.parent !== window);
            if (!isInIframe) return;
            window.parent.postMessage({ type: 'GAME_PAGE_LOADED' }, '*');
            $(document).on('game_started', function(e, gameData) {
                window.parent.postMessage({ type: 'GAME_STARTED', game: gameData }, '*');
            });
            $(document).on('game_completed', function(e, scoreData) {
                window.parent.postMessage({ type: 'GAME_COMPLETED', score: scoreData }, '*');
            });
        });
        </script>
        <?php
    }
}, 999);

/**
 * Body classes for iframe-specific styling
 */
add_filter('body_class', function($classes) {
    if (isset($_GET['iframe'])) {
        $classes[] = 'iframe-mode';
        if (is_shop() || is_product_category() || is_product()) {
            $classes[] = 'iframe-shop';
        }
        if (is_product()) {
            $classes[] = 'iframe-product';
        }
        if (is_page(['login', 'register', 'account', 'password-reset'])) {
            $classes[] = 'iframe-account';
        }
        if (is_page('gurdy-games')) {
            $classes[] = 'iframe-games';
        }
    }
    return $classes;
});

/**
 * Remove UM width restrictions in iframe mode
 */
add_action('wp_footer', function() {
    if (is_page(['login', 'register', 'account', 'password-reset']) && isset($_GET['iframe'])) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.um:not(.um-admin), .um-form').css({ 'max-width': 'none', 'width': '100%' });
            $('style').each(function() {
                var styleContent = $(this).html();
                if (styleContent && styleContent.includes('.um') && styleContent.includes('max-width')) {
                    $(this).remove();
                }
            });
            $('.entry-content').css({ 'max-width': '100%', 'width': '100%' });
        });
        </script>
        <?php
    }
}, 1000);

add_filter('um_get_form_style', function($style, $class) {
    if (isset($_GET['iframe'])) {
        $style = preg_replace('/max-width:\s*\d+px;?/', '', $style);
    }
    return $style;
}, 10, 2);

/**
 * Handle logout with proper notification
 */
add_action('wp_logout', function() {
    if (isset($_GET['iframe']) && $_GET['iframe'] == '1') {
        wp_redirect(add_query_arg('iframe_logout', '1', home_url('/logout-complete/')));
        exit;
    }
});

add_action('template_redirect', function() {
    if (isset($_GET['iframe_logout']) && $_GET['iframe_logout'] == '1') {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Logged Out</title>
            <style>
                body { font-family: sans-serif; text-align: center; padding: 40px; background: #f5f5f5; }
                .message { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 400px; margin: 0 auto; }
                .checkmark { color: #46a049; font-size: 48px; margin-bottom: 20px; }
            </style>
        </head>
        <body>
            <div class="message">
                <div class="checkmark">✓</div>
                <h2>Successfully Logged Out</h2>
                <p>Closing window...</p>
            </div>
            <script>
                window.parent.postMessage({ type: 'LOGOUT_SUCCESS' }, '*');
                setTimeout(function() {
                    window.parent.postMessage({ type: 'CLOSE_MODAL' }, '*');
                }, 1500);
            </script>
        </body>
        </html>
        <?php
        exit;
    }
});

/**
 * Preserve iframe parameter through redirects
 */
add_filter('um_get_login_page_url', function($url) {
    if (isset($_GET['iframe'])) {
        return add_query_arg('iframe', '1', $url);
    }
    return $url;
});

add_filter('um_login_redirect_url', function($url, $user_id) {
    if (isset($_GET['iframe'])) {
        return remove_query_arg('iframe', $url);
    }
    return $url;
}, 10, 2);

add_filter('um_registration_redirect_url', function($url, $user_id) {
    if (isset($_GET['iframe'])) {
        return add_query_arg('iframe', '1', get_permalink(get_page_by_path('account')));
    }
    return $url;
}, 10, 2);

add_filter('um_redirect_home_custom_url', function($url) {
    if (isset($_GET['iframe'])) {
        return add_query_arg('iframe', '1', $url);
    }
    return $url;
});

add_action('template_redirect', function() {
    if (is_page(['login', 'register', 'account', 'password-reset'])) {
        if (!isset($_GET['iframe']) && isset($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            if (strpos($referer, 'iframe=1') !== false) {
                wp_redirect(add_query_arg('iframe', '1', $_SERVER['REQUEST_URI']));
                exit;
            }
        }
    }
}, 5);

/**
 * Universal close button for iframe pages
 */
add_action('wp_footer', function() {
    ?>
    <script type="text/javascript">
    if (window.parent !== window) {
        if (!document.querySelector('.iframe-close-btn')) {
            var style = document.createElement('style');
            style.innerHTML = '.iframe-close-btn { position: fixed; top: 20px; right: 20px; z-index: 99999; background: rgba(0,0,0,0.8); color: white; border: none; border-radius: 50%; width: 40px; height: 40px; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: background-color 0.3s; } .iframe-close-btn:hover { background: rgba(0,0,0,1); }';
            document.head.appendChild(style);
            var button = document.createElement('button');
            button.className = 'iframe-close-btn';
            button.innerHTML = '×';
            button.title = 'Close';
            button.onclick = function() { window.parent.postMessage({type: 'CLOSE_MODAL'}, '*'); };
            document.body.appendChild(button);
        }
    }
    </script>
    <?php
});

/**
 * ==========================================================
 * WOOCOMMERCE BREADCRUMB CUSTOMIZATION
 * ==========================================================
 */
add_filter('woocommerce_breadcrumb_defaults', 'bc_breadcrumb_defaults');
function bc_breadcrumb_defaults() {
    return array(
        'delimiter'   => ' / ',
        'wrap_before' => '<div class="bc-breadcrumb-row"><nav class="woocommerce-breadcrumb">',
        'wrap_after'  => '</nav></div>',
        'before'      => '',
        'after'       => '',
        'home'        => 'Shop'
    );
}

// Add cart icon to breadcrumb row on single product pages
add_action('woocommerce_before_main_content', function() {
    if (is_product()) {
        add_filter('woocommerce_breadcrumb_defaults', function($defaults) {
            $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
            $cart_url = wc_get_cart_url();
            
            $cart_html = '<a href="' . esc_url($cart_url) . '" class="bc-breadcrumb-cart">';
            $cart_html .= '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>';
            if ($cart_count > 0) {
                $cart_html .= '<span class="bc-cart-count">' . $cart_count . '</span>';
            }
            $cart_html .= '</a>';
            
            $defaults['wrap_after'] = '</nav>' . $cart_html . '</div>';
            return $defaults;
        }, 20);
    }
}, 5);

add_filter('woocommerce_breadcrumb_home_url', function() {
    return get_permalink(wc_get_page_id('shop'));
});

add_filter('woocommerce_get_breadcrumb', function($crumbs) {
    if (is_shop() && count($crumbs) > 1) {
        $crumbs = array($crumbs[0]);
    }
    return $crumbs;
});

/**
 * ==========================================================
 * ULTIMATE MEMBER CUSTOMIZATION
 * ==========================================================
 */

// Hide Downloads tab from Ultimate Member
add_filter('um_account_page_default_tabs_hook', function($tabs) {
    if (isset($tabs['downloads'])) {
        unset($tabs['downloads']);
    }
    return $tabs;
}, 100);

// Hide Downloads tab from WooCommerce My Account
add_filter('woocommerce_account_menu_items', function($items) {
    unset($items['downloads']);
    return $items;
}, 999);

// Move login page elements inside the form card
add_action('wp_footer', function() {
    if (is_page('login')) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var form = $('.um-login .um-form');
            if (form.length) {
                var isLoggedIn = $('.um-login .um-misc-with-img').length > 0;
                var titleText = $('.entry-content > h1').text() || 'Log In';
                var signupPara = $('.entry-content > p').first();
                var pageTitle = $('.entry-content > h1').first();
                if (pageTitle.length) {
                    pageTitle.prependTo(form);
                    pageTitle.addClass('um-login-title');
                }
                if (signupPara.length && !isLoggedIn) {
                    signupPara.insertAfter(form.find('.um-login-title'));
                    signupPara.addClass('um-signup-text');
                } else if (isLoggedIn) {
                    signupPara.hide();
                }
            }
        });
        </script>
        <?php
    }
});

/**
 * ==========================================================
 * ACCOUNT PAGE - CUSTOM HEADER WITH USER DATA
 * ==========================================================
 */
add_action('wp_footer', function() {
    if (is_page('account') && is_user_logged_in()) {
        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        
        $display_name = $current_user->display_name;
        $first_name = $current_user->first_name;
        $last_name = $current_user->last_name;
        $username = $current_user->user_login;
        
        $location = get_user_meta($user_id, 'um_user_location', true);
        if (empty($location)) {
            $location = get_user_meta($user_id, 'billing_state', true);
        }
        if (empty($location)) {
            $location = get_user_meta($user_id, 'billing_city', true);
        }
        
        $registered = $current_user->user_registered;
        $reg_year = date('Y', strtotime($registered));
        
        $is_birdhouse_member = false;
        $user_roles = $current_user->roles;
        
        if (in_array('m_birdhouse-member', $user_roles) || 
            in_array('um_birdhouse-member', $user_roles) ||
            in_array('birdhouse-member', $user_roles) ||
            in_array('birdhouse_member', $user_roles)) {
            $is_birdhouse_member = true;
        }
        
        if (!$is_birdhouse_member) {
            foreach ($user_roles as $role) {
                if (stripos($role, 'birdhouse') !== false) {
                    $is_birdhouse_member = true;
                    break;
                }
            }
        }
        
        if (!$is_birdhouse_member) {
            $um_role = get_user_meta($user_id, 'role', true);
            if (stripos($um_role, 'birdhouse') !== false) {
                $is_birdhouse_member = true;
            }
        }
        
        $full_name = trim($first_name . ' ' . $last_name);
        if (empty($full_name)) {
            $full_name = $display_name;
        }
        
        $display_username = $username;
        
        // This large JS block requires PHP variables - must stay inline
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var accountPage = $('.um-account');
            if (!accountPage.length) return;
            if ($('.bc-account-header').length) return;
            
            var userData = {
                username: <?php echo json_encode($display_username); ?>,
                fullName: <?php echo json_encode($full_name); ?>,
                location: <?php echo json_encode($location); ?>,
                regYear: <?php echo json_encode($reg_year); ?>,
                isBirdhouseMember: <?php echo $is_birdhouse_member ? 'true' : 'false'; ?>
            };
            
            var userAvatar = $('.um-account-meta-img img').attr('src') || '';
            var nameLocationLine = userData.fullName;
            if (userData.location && userData.location.length > 0) {
                nameLocationLine += ' • ' + userData.location;
            }
            
            var headerHtml = `
                <div class="bc-account-header">
                    <h1 class="bc-account-title">Your Birdie Chaser Account</h1>
                    <div class="bc-account-banner">
                        <a href="/3d-site/" class="bc-return-3d">
                            <span class="bc-return-label">RETURN TO</span>
                            <span class="bc-return-3d-text">3D</span>
                            <span class="bc-return-exp">EXPERIENCE</span>
                            <span class="bc-return-arrow">→</span>
                        </a>
                        <div class="bc-account-avatar">
                            <img src="${userAvatar}" alt="${userData.fullName}">
                        </div>
                        <div class="bc-account-info">
                            <h2 class="bc-account-username">@${userData.username}</h2>
                            <p class="bc-account-fullname">${nameLocationLine}</p>
                            ${userData.isBirdhouseMember ? `<span class="bc-account-badge">BIRDHOUSE MEMBER SINCE ${userData.regYear}</span>` : ''}
                            <a href="#" class="bc-edit-profile" onclick="jQuery('.um-account-nav a[data-tab=general]').first().click(); return false;">
                                EDIT PROFILE <i class="um-faicon-cog"></i>
                            </a>
                        </div>
                    </div>
                </div>
            `;
            
            $('.um-account-meta').hide();
            $('.page-id-69 .entry-header').hide();
            accountPage.prepend(headerHtml);
            
            var tabConfig = {
                'general': { newName: 'Dashboard', hide: false, order: 1 },
                'orders': { newName: 'Orders', hide: false, order: 2 },
                'membership': { newName: 'Membership', hide: false, order: 3 },
                'billing': { newName: 'Addresses', hide: false, order: 4 },
                'shipping': { newName: null, hide: true, order: 99 },
                'billings': { newName: 'Payment Methods', hide: false, order: 5 },
                'payment-methods': { newName: null, hide: true, order: 99 },
                'password': { newName: 'Security', hide: false, order: 6 },
                'entries': { newName: 'Entries', hide: false, order: 7 },
                'downloads': { newName: null, hide: true, order: 99 },
                'privacy': { newName: null, hide: true, order: 99 },
                'delete': { newName: null, hide: true, order: 99 }
            };
            
            var $accordionNavs = $('.um-account-nav');
            var $tabContents = $('.um-account-tab');
            var $newTabBar = $('<div class="bc-horizontal-tabs"></div>');
            
            function isMobile() { return window.innerWidth <= 768; }
            
            function getContainerStyles() {
                if (isMobile()) {
                    return 'display: flex !important; flex-direction: column !important; flex-wrap: nowrap !important; margin: 0 0 30px 0 !important; padding: 0 !important; border: 1px solid #412818 !important; border-radius: 10px !important; background: transparent !important; overflow: hidden !important; width: 100% !important; box-sizing: border-box !important;';
                } else {
                    return 'display: inline-flex !important; flex-wrap: wrap !important; margin: 0 0 30px 0 !important; padding: 0 !important; border: 1px solid #412818 !important; border-radius: 8px !important; background: transparent !important; overflow: hidden !important;';
                }
            }
            
            function getTabStyles(isCurrent, isLast, totalTabs, index) {
                var baseStyles;
                if (isMobile()) {
                    baseStyles = 'display: flex !important; align-items: center !important; justify-content: center !important; padding: 14px 16px !important; margin: 0 !important; font-family: Outfit, sans-serif !important; font-size: 14px !important; font-weight: 700 !important; text-transform: uppercase !important; letter-spacing: 0.5px !important; text-decoration: none !important; cursor: pointer !important; transition: all 0.2s ease !important; border: none !important; border-radius: 0 !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important;' + (isLast ? '' : 'border-bottom: 1px solid #412818 !important;');
                } else {
                    baseStyles = 'display: inline-flex !important; align-items: center !important; justify-content: center !important; padding: 14px 22px !important; margin: 0 !important; font-family: Outfit, sans-serif !important; font-size: 13px !important; font-weight: 700 !important; text-transform: uppercase !important; letter-spacing: 0.5px !important; text-decoration: none !important; cursor: pointer !important; transition: all 0.2s ease !important; border: none !important; border-radius: 0 !important;' + (isLast ? '' : 'border-right: 1px solid #412818 !important;');
                }
                if (isCurrent) {
                    baseStyles += 'background: #412818 !important; color: #fbe8c6 !important;';
                } else {
                    baseStyles += 'background: transparent !important; color: #412818 !important;';
                }
                return baseStyles;
            }
            
            function applyResponsiveStyles() {
                $newTabBar.attr('style', getContainerStyles());
                var totalTabs = $newTabBar.find('.bc-tab').length;
                $newTabBar.find('.bc-tab').each(function(index) {
                    var $tab = $(this);
                    var isCurrent = $tab.hasClass('current');
                    var isLast = (index === totalTabs - 1);
                    $tab.attr('style', getTabStyles(isCurrent, isLast, totalTabs, index));
                });
            }
            
            $(window).on('resize', function() { applyResponsiveStyles(); });
            
            var activeTab = null;
            var tabsData = [];
            
            $accordionNavs.each(function() {
                var $nav = $(this);
                var $link = $nav.find('a');
                var tabId = $link.attr('data-tab');
                var isActive = $link.hasClass('current');
                if (isActive) { activeTab = tabId; }
                var config = tabConfig[tabId];
                if (!config) { $nav.hide(); return; }
                if (config.hide) { $nav.hide(); return; }
                var displayName = config.newName || $link.text().trim();
                tabsData.push({ tabId: tabId, displayName: displayName, isActive: isActive, order: config.order || 50 });
                $nav.hide();
            });
            
            tabsData.sort(function(a, b) { return a.order - b.order; });
            
            tabsData.forEach(function(tab) {
                var $newTab = $('<a href="#" class="bc-tab' + (tab.isActive ? ' current' : '') + '" data-tab="' + tab.tabId + '">' + tab.displayName + '</a>');
                $newTabBar.append($newTab);
            });
            
            $('.bc-account-header').after($newTabBar);
            
            var welcomeHtml = `
                <div class="bc-welcome-content" data-for-tab="general">
                    <p>Hello <strong>${userData.fullName}</strong>! (not ${userData.fullName}? <a href="${window.location.origin}/wp-login.php?action=logout">Log out</a>)</p>
                    <p>From your <strong>account dashboard</strong> you can view your <a href="#" class="bc-tab-link" data-tab="orders">recent orders</a>, manage your <a href="#" class="bc-tab-link" data-tab="billing">shipping and billing addresses</a>, and <a href="#" class="bc-tab-link" data-tab="password">edit your password and account details</a>.</p>
                    ${userData.isBirdhouseMember ? `<p>You are an active <strong>Birdhouse Member</strong>. <a href="https://birdiechaser.wpenginepowered.com/stripe/Y2E0NmMxYjk1MTJhN2E4MzE1ZmEzYzVhOTQ2ZTgyNjU?cancel=1">Edit membership</a></p>` : `<p>Become a <strong>Birdhouse Member</strong> today. <a href="https://birdiechaser.wpenginepowered.com/stripe/Y2E0NmMxYjk1MTJhN2E4MzE1ZmEzYzVhOTQ2ZTgyNjU?cancel=1">Edit membership</a></p>`}
                </div>
            `;
            $newTabBar.after(welcomeHtml);
            
            $(document).on('click', '.bc-tab-link', function(e) {
                e.preventDefault();
                var tabId = $(this).attr('data-tab');
                $('.bc-tab[data-tab="' + tabId + '"]').click();
            });
            
            $newTabBar.attr('style', getContainerStyles());
            
            var totalTabs = $newTabBar.find('.bc-tab').length;
            $newTabBar.find('.bc-tab').each(function(index, el) {
                var $tab = $(this);
                var isCurrent = $tab.hasClass('current');
                var isLast = (index === totalTabs - 1);
                $tab.attr('style', getTabStyles(isCurrent, isLast, totalTabs, index));
            });
            
            $newTabBar.on('click', '.bc-tab', function(e) {
                e.preventDefault();
                var $clickedTab = $(this);
                var tabId = $clickedTab.attr('data-tab');
                var wasAlreadyActive = $clickedTab.hasClass('current');
                
                if (wasAlreadyActive) {
                    $clickedTab.removeClass('current');
                    $tabContents.filter('[data-tab="' + tabId + '"]').slideUp(200);
                    var tabIndex = $newTabBar.find('.bc-tab').index($clickedTab);
                    var totalTabs = $newTabBar.find('.bc-tab').length;
                    var isLast = (tabIndex === totalTabs - 1);
                    $clickedTab.attr('style', getTabStyles(false, isLast, totalTabs, tabIndex));
                    return;
                }
                
                var totalTabs = $newTabBar.find('.bc-tab').length;
                $newTabBar.find('.bc-tab').each(function(index) {
                    var $tab = $(this);
                    var isCurrent = ($tab.attr('data-tab') === tabId);
                    var isLast = (index === totalTabs - 1);
                    if (isCurrent) { $tab.addClass('current'); } else { $tab.removeClass('current'); }
                    $tab.attr('style', getTabStyles(isCurrent, isLast, totalTabs, index));
                });
                
                $tabContents.each(function() {
                    var $content = $(this);
                    var contentTabId = $content.attr('data-tab');
                    if (contentTabId === tabId) { $content.slideDown(200); } else { $content.slideUp(200); }
                });
                
                var $originalLink = $('.um-account-nav a[data-tab="' + tabId + '"]');
                if ($originalLink.length && !$originalLink.hasClass('current')) {
                    $originalLink[0].click();
                }
            });
            
            $accordionNavs.hide();
            
            function hideUMElements() {
                $('.um-account-side').attr('style', 'display: none !important; visibility: hidden !important; width: 0 !important; height: 0 !important; overflow: hidden !important; position: absolute !important; left: -9999px !important; pointer-events: none !important;');
                $('.um-account-nav').attr('style', 'display: none !important; visibility: hidden !important; width: 0 !important; height: 0 !important; max-height: 0 !important; overflow: hidden !important; position: absolute !important; left: -9999px !important; opacity: 0 !important; pointer-events: none !important;');
                $('.um-account-meta').attr('style', 'display: none !important;');
            }
            
            hideUMElements();
            setTimeout(hideUMElements, 100);
            setTimeout(hideUMElements, 300);
            setTimeout(hideUMElements, 500);
            setTimeout(hideUMElements, 1000);
            
            // Handle "Return to 3D Experience" button - close iframe instead of navigating
            $(document).on('click', '.bc-return-3d', function(e) {
                e.preventDefault();
                if (window.parent !== window) {
                    window.parent.postMessage({ action: 'closeIframe' }, '*');
                }
            });
        });
        </script>
        <?php
    }
});

/**
 * ==========================================================
 * SHOP FILTER SLIDE-OUT PANEL
 * ==========================================================
 */

/**
 * Fix: Strip "view-all" from filter query parameters
 * 
 * The WPC filter plugin treats "View all" as a selectable taxonomy term,
 * appending "view-all" to the URL (e.g. ?style=view-all). Since no product
 * has that term, WooCommerce returns zero results and hides shop controls.
 * 
 * Safety net: redirect any request containing "view-all" to the clean shop page.
 */
add_action('template_redirect', function() {
    if (!is_shop() && !is_product_category() && !is_product_tag()) {
        return;
    }
    
    foreach ($_GET as $key => $value) {
        if (is_string($value) && strpos($value, 'view-all') !== false) {
            wp_safe_redirect(get_permalink(wc_get_page_id('shop')), 302);
            exit;
        }
    }
}, 5);

// Hide duplicate chips at page top
add_action('wp_head', function() {
    if (is_shop() || is_product_category() || is_product_tag()) {
        echo '<style id="bc-hide-top-chips">.wpc-custom-selected-terms { display: none !important; }</style>';
    }
}, 1);

// Add filter button BEFORE the sorting dropdown
add_action('woocommerce_before_shop_loop', function() {
    ?>
    <div class="bc-shop-controls">
        <button class="bc-filter-toggle" id="bcFilterToggle">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="4" y1="6" x2="20" y2="6"></line>
                <line x1="4" y1="12" x2="20" y2="12"></line>
                <line x1="4" y1="18" x2="20" y2="18"></line>
                <circle cx="8" cy="6" r="2" fill="currentColor"></circle>
                <circle cx="16" cy="12" r="2" fill="currentColor"></circle>
                <circle cx="10" cy="18" r="2" fill="currentColor"></circle>
            </svg>
            <span>Filter</span>
        </button>
    <?php
}, 25);

// Close the wrapper div after ordering and add cart icon
add_action('woocommerce_before_shop_loop', function() {
    $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    ?>
        <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="bc-cart-icon-inline">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <?php if ($cart_count > 0) : ?>
                <span class="bc-cart-count-inline"><?php echo esc_html($cart_count); ?></span>
            <?php endif; ?>
        </a>
    </div>
    <?php
}, 35);

// Add filter panel and overlay to footer
add_action('wp_footer', function() {
    if (is_shop() || is_product_category() || is_product_tag()) {
        ?>
        <div class="bc-filter-overlay" id="bcFilterOverlay"></div>
        <div class="bc-filter-panel" id="bcFilterPanel">
            <div class="bc-filter-panel-header">
                <h3>Filter</h3>
                <button class="bc-filter-close" id="bcFilterClose">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="bc-filter-panel-content">
                <?php 
                if (is_active_sidebar('left-sidebar')) {
                    dynamic_sidebar('left-sidebar');
                } elseif (shortcode_exists('fe_widget')) {
                    echo do_shortcode('[fe_widget]');
                } else {
                    echo '<p>No filters available</p>';
                }
                ?>
            </div>
            <div class="bc-filter-panel-footer">
                <button class="bc-filter-clear" id="bcFilterClear">Clear All</button>
                <button class="bc-filter-apply" id="bcFilterApply">Apply Filters</button>
            </div>
        </div>
        
        <script>
        (function() {
            const toggle = document.getElementById('bcFilterToggle');
            const panel = document.getElementById('bcFilterPanel');
            const overlay = document.getElementById('bcFilterOverlay');
            const closeBtn = document.getElementById('bcFilterClose');
            const applyBtn = document.getElementById('bcFilterApply');
            const clearBtn = document.getElementById('bcFilterClear');
            
            if (!toggle || !panel) return;
            
            /**
             * Fix: "View all" in filter panel acts as "Clear all" — resets to clean shop URL.
             */
            var shopUrl = '<?php echo esc_url(get_permalink(wc_get_page_id("shop"))); ?>';
            
            panel.addEventListener('click', function(e) {
                var link = e.target.closest('a');
                if (!link) return;
                
                var text = (link.textContent || '').trim().toLowerCase();
                var href = link.getAttribute('href') || '';
                
                if (text === 'view all' || href.indexOf('view-all') !== -1) {
                    e.preventDefault();
                    e.stopPropagation();
                    window.location.href = shopUrl;
                }
            }, true);
            
            var originalChips = document.querySelector('.wpc-custom-selected-terms ul.wpc-filter-chips-list');
            var shopControls = document.querySelector('.bc-shop-controls');
            
            if (originalChips && shopControls) {
                var chipsClone = originalChips.cloneNode(true);
                chipsClone.classList.add('bc-relocated-chips');
                shopControls.parentNode.insertBefore(chipsClone, shopControls);
                originalChips.closest('.wpc-custom-selected-terms').style.display = 'none';
            }
            
            /**
             * Fix: Chip removal (×) that would leave "view-all" → redirect to clean shop URL.
             */
            document.addEventListener('click', function(e) {
                var chipLink = e.target.closest('.bc-relocated-chips a, .wpc-filter-chips-list a');
                if (!chipLink) return;
                
                var href = chipLink.getAttribute('href') || '';
                if (href.indexOf('view-all') !== -1) {
                    e.preventDefault();
                    e.stopPropagation();
                    window.location.href = shopUrl;
                }
            }, true);
            
            function openPanel() {
                panel.classList.add('is-open');
                overlay.classList.add('is-visible');
                document.body.style.overflow = 'hidden';
            }
            
            function closePanel() {
                panel.classList.remove('is-open');
                overlay.classList.remove('is-visible');
                document.body.style.overflow = '';
            }
            
            toggle.addEventListener('click', openPanel);
            closeBtn.addEventListener('click', closePanel);
            overlay.addEventListener('click', closePanel);
            applyBtn.addEventListener('click', closePanel);
            
            clearBtn.addEventListener('click', function() {
                panel.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
                panel.querySelectorAll('input[type="radio"]').forEach(rb => rb.checked = false);
                panel.querySelectorAll('input[type="number"]').forEach(input => input.value = '');
                window.location.href = '<?php echo esc_url(get_permalink(wc_get_page_id("shop"))); ?>';
            });
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closePanel();
            });
        })();
        </script>
        <?php
    }
});

/**
 * ==========================================================
 * SVG UPLOAD SUPPORT
 * ==========================================================
 */
add_filter('upload_mimes', function($mimes) {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
});

add_action('admin_head', function() {
    echo '<style>.attachment-266x266, .thumbnail img[src$=".svg"] { width: 100% !important; height: auto !important; }</style>';
});

add_filter('wp_prepare_attachment_for_js', function($response, $attachment, $meta) {
    if ($response['mime'] === 'image/svg+xml') {
        $response['sizes'] = array('full' => array('url' => $response['url']));
    }
    return $response;
}, 10, 3);

/**
 * ==========================================================
 * GURDY SCAN HANDLER
 * Dynamic /scan/GURDYXXXX and /found/GURDYXXXX pages
 * Plus CF7 marker updates for opt-in and found workflows
 * ==========================================================
 */
require_once get_stylesheet_directory() . '/gurdy-scan-handler.php';
require_once get_stylesheet_directory() . '/giveaway-banners.php';

/** CF7 removes <br> between fields **/
add_filter('wpcf7_autop_or_not', '__return_false');

add_action('init', function() {
    $allowed_origins = array(
        'https://birdiechaser.com',
        'https://birdiechaser.wpenginepowered.com'
    );
    
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    if (in_array($origin, $allowed_origins)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, X-WP-Nonce, Content-Disposition, Content-MD5, Content-Type, X-Wpgmza-Action-Nonce');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('CDN-Cache-Control: no-store');
        header('Cloudflare-CDN-Cache-Control: no-store');
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        status_header(200);
        exit();
    }
}, 1);

?>