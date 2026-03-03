<?php
/**
 * Plugin Name: Gurdy's Games
 * Plugin URI: https://birdiechaser.com
 * Description: Weekly golf-themed games where users play to enter the Gurdy's Games Pot prize drawing. One game per week, Monday-Saturday.
 * Version: 1.0.0
 * Author: Birdie Chaser
 * Author URI: https://birdiechaser.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: gurdys-games
 */

// Prevent direct file access (WordPress security requirement)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin path constants used across all template files and classes
define( 'GURDY_VERSION', '1.0.0' );
define( 'GURDY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GURDY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GURDY_PLUGIN_FILE', __FILE__ );

// Load core classes only if files exist (prevents fatal errors during updates)
if ( file_exists( GURDY_PLUGIN_DIR . 'classes/week-manager.php' ) ) {
    require_once GURDY_PLUGIN_DIR . 'classes/week-manager.php';
}

if ( file_exists( GURDY_PLUGIN_DIR . 'classes/user-tracker.php' ) ) {
    require_once GURDY_PLUGIN_DIR . 'classes/user-tracker.php';
}

if ( file_exists( GURDY_PLUGIN_DIR . 'classes/game-handler.php' ) ) {
    require_once GURDY_PLUGIN_DIR . 'classes/game-handler.php';
}

if ( file_exists( GURDY_PLUGIN_DIR . 'classes/admin.php' ) ) {
    require_once GURDY_PLUGIN_DIR . 'classes/admin.php';
}

// Run once on plugin activation to register CPT and flush permalinks
register_activation_hook( __FILE__, 'gurdy_activate_plugin' );
function gurdy_activate_plugin() {
    // Register CPT before flushing (required for permalink structure)
    gurdy_register_post_type();
    flush_rewrite_rules();
    
    // Store version for future migration checks
    add_option( 'gurdy_version', GURDY_VERSION );
}

// Clean up permalink rules on deactivation (prevents 404s on CPT URLs)
register_deactivation_hook( __FILE__, 'gurdy_deactivate_plugin' );
function gurdy_deactivate_plugin() {
    flush_rewrite_rules();
}

// Register custom post type for game content (admin creates game definitions here)
add_action( 'init', 'gurdy_register_post_type' );
function gurdy_register_post_type() {
    $labels = array(
        'name'                  => 'Game Content',
        'singular_name'         => 'Game',
        'menu_name'             => 'Gurdy\'s Games',
        'add_new'               => 'Add New Game',
        'add_new_item'          => 'Add New Game',
        'edit_item'             => 'Edit Game',
        'new_item'              => 'New Game',
        'view_item'             => 'View Game',
        'search_items'          => 'Search Games',
        'not_found'             => 'No games found',
        'not_found_in_trash'    => 'No games found in trash',
    );

    $args = array(
        'labels'              => $labels,
        // Hidden from frontend (no archive pages or single-post URLs needed)
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_icon'           => 'dashicons-games',
        'capability_type'     => 'post',
        'hierarchical'        => false,
        // Only title and editor supported (meta boxes handle game config)
        'supports'            => array( 'title', 'editor' ),
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
    );

    register_post_type( 'gurdy_game_content', $args );
}

// Localize AJAX variables for game completion handler (must load on all pages)
add_action( 'wp_enqueue_scripts', 'gurdy_enqueue_assets' );
function gurdy_enqueue_assets() {
    // jQuery already included by WordPress core
    wp_enqueue_script( 'jquery' );
    
    // Only localize if class exists (prevents errors during plugin updates)
    if ( class_exists( 'GurdysGames_Week_Manager' ) ) {
        $week_manager = new GurdysGames_Week_Manager();
        
        // Expose AJAX endpoint and nonce to frontend game templates
        wp_localize_script( 'jquery', 'gurdy_ajax', array(
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'gurdy_games_nonce' ),
            'user_id'      => get_current_user_id(),
            'current_week' => $week_manager->get_current_week(),
            'plugin_url'   => GURDY_PLUGIN_URL,
        ) );
    }
}

// Display active game for current week (used in page editor)
add_shortcode( 'gurdy_current_game', 'gurdy_render_game_shortcode' );
function gurdy_render_game_shortcode() {
    // Fail gracefully if class missing (during plugin update or file corruption)
    if ( ! class_exists( 'GurdysGames_Game_Handler' ) ) {
        return '<p>Game system is loading. Please check back soon.</p>';
    }
    
    $handler = new GurdysGames_Game_Handler();
    return $handler->display_current_game();
}

// Display user's total wins and current week status (used in account pages)
add_shortcode( 'gurdy_user_stats', 'gurdy_render_stats_shortcode' );
function gurdy_render_stats_shortcode() {
    // Auth required for user-specific meta queries
    if ( ! is_user_logged_in() ) {
        return '<p>Please log in to view your stats.</p>';
    }
    
    // Fail gracefully if class missing (during plugin update or file corruption)
    if ( ! class_exists( 'GurdysGames_User_Tracker' ) ) {
        return '<p>Stats system is loading. Please check back soon.</p>';
    }
    
    $tracker = new GurdysGames_User_Tracker();
    return $tracker->display_user_stats();
}

// Display arcade mode - all historical games playable without tracking
add_shortcode( 'gurdy_arcade', 'gurdy_render_arcade_shortcode' );
function gurdy_render_arcade_shortcode() {
    if ( ! class_exists( 'GurdysGames_Game_Handler' ) ) {
        return '<p>Arcade is loading. Please check back soon.</p>';
    }
    
    $handler = new GurdysGames_Game_Handler();
    
    // Check if playing specific game
    if ( isset( $_GET['play'] ) && is_numeric( $_GET['play'] ) ) {
        $game_id = absint( $_GET['play'] );
        return $handler->display_arcade_game( $game_id );
    }
    
    // Otherwise show game gallery
    return $handler->display_arcade();
}

// Initialize admin meta boxes and menu pages (backend only)
if ( is_admin() && class_exists( 'GurdysGames_Admin' ) ) {
    $admin = new GurdysGames_Admin();
    $admin->init();
}