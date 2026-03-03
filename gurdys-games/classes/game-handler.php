<?php
/**
 * Game Handler Class
 * 
 * Manages game display logic and user interaction for Gurdy's Games weekly
 * prize system. Handles state validation (login, Sunday lockout, completion
 * status) and renders appropriate UI based on user eligibility.
 * 
 * Also handles Gurdy's Arcade - unlimited play mode without tracking.
 * 
 * @package GurdysGames
 * @since 1.0.0
 */

// Prevent direct file access (WordPress security standard)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GurdysGames_Game_Handler {
    
    /**
     * Check if plugin debug mode is enabled
     * 
     * @return bool True if debug mode active
     */
    private function is_debug_mode() {
        return (bool) get_option( 'gurdy_debug_mode', false );
    }
    
    /**
     * Get transparent background CSS
     * 
     * @return string CSS for transparent page background
     */
    private function get_transparent_bg_css() {
        return '
            /* Make page background transparent */
            body,
            html,
            .site,
            .site-main,
            .site-content,
            .content-area,
            .entry-content,
            .inside-article,
            .container,
            .grid-container,
            main,
            article,
            .page,
            .hentry,
            .post,
            #page,
            #content,
            #primary,
            #main,
            .wp-block-group,
            .wp-block-columns,
            .elementor-section,
            .elementor-container,
            .elementor-widget-wrap,
            .elementor-element {
                background: transparent !important;
                background-color: transparent !important;
            }
        ';
    }
    
    /**
     * Display current week's game (called by shortcode)
     * 
     * @return string HTML output for [gurdy_current_game] shortcode
     */
    public function display_current_game() {
        $week_manager = new GurdysGames_Week_Manager();
        $user_tracker = new GurdysGames_User_Tracker();
        
        $user_id = get_current_user_id();
        $debug_mode = $this->is_debug_mode();
        
        // Console logging for debugging
        if ( $debug_mode ) {
            echo '<script>console.log("[Gurdy Debug] Mode: ACTIVE - Restrictions bypassed");</script>';
        }
        
        // Skip all validation in debug mode
        if ( ! $debug_mode ) {
            // Authentication required for tracking weekly entries
            if ( ! $user_id ) {
                echo '<script>console.log("[Gurdy] Validation Failed: User not logged in");</script>';
                return $this->render_login_required();
            }
            
            // Sunday lockout enforced while team selects weekly winner
            if ( $week_manager->is_sunday() ) {
                echo '<script>console.log("[Gurdy] Validation Failed: Sunday lockout active");</script>';
                return $this->render_sunday_closed();
            }
            
            // One game per user per week - prevent duplicate entries
            if ( $user_tracker->has_completed_this_week( $user_id ) ) {
                echo '<script>console.log("[Gurdy] Validation Failed: User already completed this week");</script>';
                return $this->render_already_completed( $week_manager );
            }
            
            echo '<script>console.log("[Gurdy] Validation Passed: User eligible to play");</script>';
        }
        
        // Fetch active game for current week from custom post type
        $active_game = $this->get_active_game();
        
        if ( ! $active_game ) {
            echo '<script>console.log("[Gurdy] Error: No active game found for current week");</script>';
            return $this->render_no_game_available( $week_manager );
        }
        
        echo '<script>console.log("[Gurdy] Active Game:", ' . wp_json_encode( array(
            'title' => $active_game->post_title,
            'template' => get_post_meta( $active_game->ID, 'game_template', true ),
            'week' => get_post_meta( $active_game->ID, 'week_identifier', true )
        ) ) . ');</script>';
        
        // Build output
        $output = '';
        
        // Show debug notice banner if in test mode (outside main container)
        if ( $debug_mode ) {
            $output .= '<div style="background: #fff3cd; border: 3px solid #856404; padding: 15px; margin: 0 auto 15px; max-width: 900px; width: calc(100% - 24px); border-radius: 12px; text-align: center; font-family: var(--font-body);">
                <div style="font-size: 1.25em; margin-bottom: 6px;">🧪</div>
                <div style="font-weight: bold; color: #856404; margin-bottom: 4px; font-size: 0.95rem;">DEBUG MODE ACTIVE</div>
                <div style="font-size: 0.85rem; color: #856404;">Completions will not count toward prize entries.</div>
            </div>';
        }
        
        // Single unified game container with header + game content
        $output .= $this->render_game_container( $active_game );
        
        return $output;
    }
    
    /**
     * Get active game post for current week
     * 
     * @return WP_Post|null Active game post or null if none found
     */
    public function get_active_game() {
        $week_manager = new GurdysGames_Week_Manager();
        $current_week = $week_manager->get_current_week();
        
        echo '<script>console.log("[Gurdy] Querying for active game - Week: ' . esc_js( $current_week ) . '");</script>';
        
        $args = array(
            'post_type'      => 'gurdy_game_content',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array(
                    'key'     => 'week_identifier',
                    'value'   => $current_week,
                    'compare' => '='
                ),
                array(
                    'key'     => 'is_active',
                    'value'   => '1',
                    'compare' => '='
                )
            )
        );
        
        $query = new WP_Query( $args );
        
        if ( $query->have_posts() ) {
            echo '<script>console.log("[Gurdy] Active game found:", "' . esc_js( $query->posts[0]->post_title ) . '");</script>';
            return $query->posts[0];
        }
        
        echo '<script>console.log("[Gurdy] No active game found for week ' . esc_js( $current_week ) . '");</script>';
        return null;
    }
    
    /**
     * Render unified game container with branded header + game content
     * 
     * @param WP_Post $game_post Game post object from custom post type
     * @return string HTML output with game interface
     */
    private function render_game_container( $game_post ) {
        $game_template = get_post_meta( $game_post->ID, 'game_template', true );
        $game_data_json = get_post_meta( $game_post->ID, 'game_data', true );
        $game_data = json_decode( $game_data_json, true );
        
        echo '<script>console.log("[Gurdy] Loading game template:", "' . esc_js( $game_template ) . '");</script>';
        
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            echo '<script>console.error("[Gurdy] JSON Parse Error:", "' . esc_js( json_last_error_msg() ) . '");</script>';
        } else {
            echo '<script>console.log("[Gurdy] Game data loaded successfully");</script>';
        }
        
        // Verify template file exists before including
        $template_path = GURDY_PLUGIN_DIR . 'games/' . $game_template . '.php';
        
        if ( ! file_exists( $template_path ) ) {
            echo '<script>console.error("[Gurdy] Template file not found:", "' . esc_js( $template_path ) . '");</script>';
            return '<div id="gurdy-game-area"><p>Game template not found. Please contact administrator.</p></div>';
        }
        
        echo '<script>console.log("[Gurdy] Template file found:", "' . esc_js( $template_path ) . '");</script>';
        
        // Not arcade mode for regular games
        $arcade_mode = false;
        
        ob_start();
        ?>
        <style>
            <?php echo $this->get_transparent_bg_css(); ?>
            
            /* Unified Game Container - 3:2 aspect ratio (900px x 600px) */
            .gurdy-game-wrapper {
                max-width: 900px;
                width: calc(100% - 24px);
                margin: 0 auto;
                font-family: var(--font-body);
                border: var(--stroke-medium) solid var(--color-brown-dark);
                border-radius: var(--radius-standard);
                overflow: hidden;
                background: var(--color-brown-dark);
                aspect-ratio: 3 / 2;
                display: flex;
                flex-direction: column;
            }

            .gurdy-game-header {
                background: var(--gradient-brown);
                color: var(--color-cream-light);
                padding: 22px 18px;
                text-align: center;
                position: relative;
                flex-shrink: 0;
            }

            .gurdy-game-header-star {
                position: absolute;
                width: 18px;
                height: 18px;
                fill: var(--color-yellow-bright);
            }

            .gurdy-game-header-star.top-left { left: 12px; top: 18px; }
            .gurdy-game-header-star.top-right { right: 12px; top: 18px; }
            .gurdy-game-header-star.bottom-left { left: 28px; bottom: 16px; width: 12px; height: 12px; }
            .gurdy-game-header-star.bottom-right { right: 28px; bottom: 16px; width: 12px; height: 12px; }

            .gurdy-game-header h1 {
                font-family: var(--font-heading);
                font-weight: var(--font-weight-bold);
                font-size: clamp(1.5rem, 5vw, 2rem);
                margin: 0;
                letter-spacing: 2px;
                color: var(--color-cream-light);
                line-height: 1.1;
            }

            .gurdy-game-content {
                background: var(--gradient-cream);
                padding: 25px 20px;
                flex: 1;
                overflow-y: auto;
            }

            /* Tablet and up */
            @media (min-width: 640px) {
                .gurdy-game-wrapper {
                    width: 100%;
                }
                
                .gurdy-game-header {
                    padding: 25px 20px;
                }
                
                .gurdy-game-header-star {
                    width: 20px;
                    height: 20px;
                }
                
                .gurdy-game-header-star.top-left { left: 15px; top: 20px; }
                .gurdy-game-header-star.top-right { right: 15px; top: 20px; }
                .gurdy-game-header-star.bottom-left { left: 30px; bottom: 18px; width: 14px; height: 14px; }
                .gurdy-game-header-star.bottom-right { right: 30px; bottom: 18px; width: 14px; height: 14px; }
                
                .gurdy-game-content {
                    padding: 30px 25px;
                }
            }
            
            /* Mobile: remove fixed aspect ratio for better usability */
            @media (max-width: 639px) {
                .gurdy-game-wrapper {
                    aspect-ratio: auto;
                }
            }
        </style>

        <div id="gurdy-game-area" class="gurdy-game-wrapper">
            <!-- Branded Header (single source - update here for all games) -->
            <div class="gurdy-game-header">
                <svg class="gurdy-game-header-star top-left" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                <svg class="gurdy-game-header-star top-right" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                <svg class="gurdy-game-header-star bottom-left" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                <svg class="gurdy-game-header-star bottom-right" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                <h1>GURDY'S GAMES</h1>
            </div>

            <!-- Game Content (from template - no outer wrapper in templates) -->
            <div class="gurdy-game-content">
                <?php include $template_path; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Display Gurdy's Arcade - gallery of all playable games
     * 
     * Shows all published games regardless of week or active status.
     * No login required, no restrictions - pure fun mode.
     * 
     * @return string HTML output for [gurdy_arcade] shortcode
     */
    public function display_arcade() {
        // Query ALL published games (not just active/current week)
        $args = array(
            'post_type'      => 'gurdy_game_content',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'meta_value',
            'meta_key'       => 'week_identifier',
            'order'          => 'DESC',
        );
        
        $games = new WP_Query( $args );
        
        if ( ! $games->have_posts() ) {
            return $this->render_arcade_empty();
        }
        
        // Capture current page URL BEFORE the loop changes global $post
        $arcade_page_url = get_permalink( get_queried_object_id() );
        
        ob_start();
        ?>
        <style>
            <?php echo $this->get_transparent_bg_css(); ?>
            
            .arcade-wrapper {
                max-width: 900px;
                width: calc(100% - 24px);
                margin: 0 auto;
                font-family: var(--font-body);
            }
            
            .arcade-header {
                background: var(--gradient-brown);
                color: var(--color-cream-light);
                padding: 30px 25px;
                text-align: center;
                border-radius: var(--radius-standard) var(--radius-standard) 0 0;
                border: var(--stroke-medium) solid var(--color-brown-dark);
                border-bottom: none;
                position: relative;
            }
            
            .arcade-header h1 {
                font-family: var(--font-heading);
                font-weight: var(--font-weight-bold);
                font-size: clamp(1.75rem, 5vw, 2.5rem);
                margin: 0 0 8px 0;
                letter-spacing: 2px;
                color: var(--color-cream-light);
            }
            
            .arcade-header p {
                font-size: clamp(0.9rem, 2.5vw, 1rem);
                margin: 0;
                opacity: 0.9;
            }
            
            .arcade-badge {
                display: inline-block;
                background: var(--color-yellow-bright);
                color: var(--color-brown-dark);
                padding: 4px 12px;
                border-radius: 20px;
                font-size: 0.75rem;
                font-weight: var(--font-weight-bold);
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-bottom: 12px;
            }
            
            .arcade-content {
                background: var(--gradient-cream);
                padding: 25px 20px;
                border: var(--stroke-medium) solid var(--color-brown-dark);
                border-top: none;
                border-radius: 0 0 var(--radius-standard) var(--radius-standard);
            }
            
            .arcade-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
            }
            
            .arcade-card {
                background: var(--color-cream-light);
                border: var(--stroke-medium) solid var(--color-brown-dark);
                border-radius: var(--radius-standard);
                padding: 20px;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
            }
            
            /* Hover only on devices that support it (not touch) */
            @media (hover: hover) {
                .arcade-card:hover {
                    transform: translateY(-4px);
                    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
                }
            }
            
            .arcade-card-week {
                font-size: 0.75rem;
                font-weight: var(--font-weight-bold);
                color: var(--color-text-muted);
                text-transform: uppercase;
                letter-spacing: 1px;
                margin: 0 0 8px 0;
            }
            
            .arcade-card-title {
                font-family: var(--font-heading);
                font-size: clamp(1.1rem, 3vw, 1.25rem);
                font-weight: var(--font-weight-bold);
                color: var(--color-brown-dark);
                margin: 0 0 8px 0;
                line-height: 1.3;
            }
            
            .arcade-card-type {
                display: inline-block;
                background: var(--color-cream-medium);
                color: var(--color-brown-dark);
                padding: 4px 10px;
                border-radius: 12px;
                font-size: 0.75rem;
                font-weight: var(--font-weight-medium);
                margin: 0 0 15px 0;
            }
            
            .arcade-card-btn {
                display: block;
                width: 100%;
                font-family: var(--font-body);
                font-weight: var(--font-weight-bold);
                font-size: 0.95rem;
                text-transform: uppercase;
                text-align: center;
                text-decoration: none;
                color: var(--color-cream-light);
                background: var(--color-brown-dark);
                border: none;
                border-radius: var(--radius-standard);
                padding: 12px 20px;
                cursor: pointer;
                transition: opacity 0.2s ease, transform 0.2s ease;
                -webkit-tap-highlight-color: transparent;
            }
            
            /* Force color on ALL link states to prevent browser defaults */
            .arcade-card-btn:link,
            .arcade-card-btn:visited,
            .arcade-card-btn:focus,
            .arcade-card-btn:active {
                color: var(--color-cream-light);
                text-decoration: none;
            }
            
            /* Hover only on devices that support it (not touch) */
            @media (hover: hover) {
                .arcade-card-btn:hover {
                    opacity: 0.9;
                    color: var(--color-cream-light);
                }
            }
            
            /* Focus state */
            .arcade-card-btn:focus {
                outline: none;
            }
            
            /* Active state for immediate tap feedback on touch */
            .arcade-card-btn:active {
                opacity: 0.85;
                transform: scale(0.98);
            }
            
            .arcade-back-link {
                display: inline-block;
                margin-bottom: 20px;
                color: var(--color-brown-dark);
                text-decoration: none;
                font-weight: var(--font-weight-medium);
                font-size: 0.95rem;
                -webkit-tap-highlight-color: transparent;
            }
            
            /* Hover only on devices that support it (not touch) */
            @media (hover: hover) {
                .arcade-back-link:hover {
                    text-decoration: underline;
                }
            }
            
            /* Active state for tap feedback */
            .arcade-back-link:active {
                opacity: 0.7;
            }
            
            @media (max-width: 640px) {
                .arcade-header {
                    padding: 25px 18px;
                }
                
                .arcade-content {
                    padding: 20px 15px;
                }
                
                .arcade-grid {
                    grid-template-columns: 1fr;
                    gap: 15px;
                }
            }
        </style>
        
        <div class="arcade-wrapper">
            <div class="arcade-header">
                <div class="arcade-badge">🕹️ Arcade Mode</div>
                <h1>GURDY'S ARCADE</h1>
                <p>Play any game, anytime — just for fun!</p>
            </div>
            
            <div class="arcade-content">
                <div class="arcade-grid">
                    <?php
                    while ( $games->have_posts() ) {
                        $games->the_post();
                        $game_id = get_the_ID();
                        $template = get_post_meta( $game_id, 'game_template', true );
                        $week = get_post_meta( $game_id, 'week_identifier', true );
                        $is_active = get_post_meta( $game_id, 'is_active', true );
                        
                        // Format template name for display
                        $template_names = array(
                            'memory-match'  => 'Memory Match',
                            'gurdys-bag'    => 'Gurdy\'s Bag',
                            'emoji-riddle'  => 'Emoji Riddle',
                            'quick-fire'    => 'Quick Fire',
                            'memory-match'  => 'Memory Match',
                            'gurdys-bag'    => 'Gurdy\'s Bag',
                            'emoji-riddle'  => 'Emoji Riddle',
                            'quick-fire'    => 'Quick Fire',
                            'catch-gurdy'   => 'Catch Gurdy',
                            'puzzle-drop'   => 'Puzzle Drop',
                        );
                        $template_display = isset( $template_names[ $template ] ) ? $template_names[ $template ] : ucwords( str_replace( '-', ' ', $template ) );
                        
                        // Format week for display
                        $week_display = '';
                        if ( $week ) {
                            $parts = explode( '_', $week );
                            if ( count( $parts ) === 2 ) {
                                $week_display = 'Week ' . intval( $parts[1] ) . ', ' . $parts[0];
                            }
                        }
                        
                        // Use the arcade page URL we captured before the loop
                        $play_url = add_query_arg( 'play', $game_id, $arcade_page_url );
                        ?>
                        <div class="arcade-card">
                            <p class="arcade-card-week"><?php echo esc_html( $week_display ); ?><?php echo $is_active === '1' ? ' • 🟢 Active' : ''; ?></p>
                            <h3 class="arcade-card-title"><?php the_title(); ?></h3>
                            <span class="arcade-card-type"><?php echo esc_html( $template_display ); ?></span>
                            <a href="<?php echo esc_url( $play_url ); ?>" class="arcade-card-btn">Play Now</a>
                        </div>
                        <?php
                    }
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Display specific game in arcade mode (no tracking)
     * 
     * Loads game without any restrictions or completion tracking.
     * Perfect for testing or letting users replay old games.
     * 
     * @param int $game_id Post ID of the game to display
     * @return string HTML output
     */
    public function display_arcade_game( $game_id ) {
        $game_post = get_post( $game_id );
        
        // Validate game exists and is correct post type
        if ( ! $game_post || $game_post->post_type !== 'gurdy_game_content' ) {
            return $this->render_arcade_game_not_found();
        }
        
        $game_template = get_post_meta( $game_id, 'game_template', true );
        $game_data_json = get_post_meta( $game_id, 'game_data', true );
        $game_data = json_decode( $game_data_json, true );
        
        // Verify template file exists
        $template_path = GURDY_PLUGIN_DIR . 'games/' . $game_template . '.php';
        
        if ( ! file_exists( $template_path ) ) {
            return '<div style="padding: 20px; text-align: center;"><p>Game template not found.</p></div>';
        }
        
        // Set arcade mode flag for template
        $arcade_mode = true;
        
        // Get arcade page URL for back link
        $arcade_url = remove_query_arg( 'play' );
        
        ob_start();
        ?>
        <style>
            <?php echo $this->get_transparent_bg_css(); ?>
            
            .arcade-game-wrapper {
                max-width: 900px;
                width: calc(100% - 24px);
                margin: 0 auto;
                font-family: var(--font-body);
            }
            
            .arcade-game-back {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                margin-bottom: 15px;
                color: var(--color-brown-dark);
                text-decoration: none;
                font-weight: var(--font-weight-medium);
                font-size: 0.9rem;
                padding: 8px 0;
                -webkit-tap-highlight-color: transparent;
            }
            
            /* Force color on ALL link states to prevent browser defaults */
            .arcade-game-back:link,
            .arcade-game-back:visited,
            .arcade-game-back:focus,
            .arcade-game-back:active {
                color: var(--color-brown-dark);
                text-decoration: none;
            }
            
            /* Hover only on devices that support it (not touch) */
            @media (hover: hover) {
                .arcade-game-back:hover {
                    text-decoration: underline;
                }
            }
            
            /* Active state for tap feedback */
            .arcade-game-back:active {
                opacity: 0.7;
            }
            
            .arcade-mode-banner {
                background: linear-gradient(135deg, #a855f7 0%, #7c3aed 100%);
                color: white;
                padding: 12px 18px;
                border-radius: var(--radius-standard) var(--radius-standard) 0 0;
                text-align: center;
                font-size: 0.85rem;
                font-weight: var(--font-weight-bold);
                letter-spacing: 1px;
                text-transform: uppercase;
            }
            
            .arcade-game-container {
                border: var(--stroke-medium) solid var(--color-brown-dark);
                border-radius: var(--radius-standard);
                overflow: hidden;
                background: var(--color-brown-dark);
                aspect-ratio: 3 / 2;
                display: flex;
                flex-direction: column;
            }
            
            .arcade-game-container .gurdy-game-header {
                border-radius: 0;
            }
            
            .arcade-game-header {
                background: var(--gradient-brown);
                color: var(--color-cream-light);
                padding: 22px 18px;
                text-align: center;
                position: relative;
                flex-shrink: 0;
            }
            
            .arcade-game-header h1 {
                font-family: var(--font-heading);
                font-weight: var(--font-weight-bold);
                font-size: clamp(1.5rem, 5vw, 2rem);
                margin: 0;
                letter-spacing: 2px;
                color: var(--color-cream-light);
                line-height: 1.1;
            }
            
            .arcade-game-header-star {
                position: absolute;
                width: 18px;
                height: 18px;
                fill: var(--color-yellow-bright);
            }
            
            .arcade-game-header-star.top-left { left: 12px; top: 18px; }
            .arcade-game-header-star.top-right { right: 12px; top: 18px; }
            
            .arcade-game-content {
                background: var(--gradient-cream);
                padding: 25px 20px;
                flex: 1;
                overflow-y: auto;
            }
            
            @media (min-width: 640px) {
                .arcade-game-header {
                    padding: 25px 20px;
                }
                
                .arcade-game-content {
                    padding: 30px 25px;
                }
            }
            
            /* Mobile: remove fixed aspect ratio for better usability */
            @media (max-width: 639px) {
                .arcade-game-container {
                    aspect-ratio: auto;
                }
            }
        </style>
        
        <div class="arcade-game-wrapper">
            <a href="<?php echo esc_url( $arcade_url ); ?>" class="arcade-game-back">
                ← Back to Arcade
            </a>
            
            <div class="arcade-game-container">
                <div class="arcade-mode-banner">🕹️ Arcade Mode — Just for Fun!</div>
                
                <!-- Branded Header -->
                <div class="arcade-game-header">
                    <svg class="arcade-game-header-star top-left" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                    </svg>
                    <svg class="arcade-game-header-star top-right" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                    </svg>
                    <h1>GURDY'S GAMES</h1>
                </div>
                
                <!-- Game Content -->
                <div class="arcade-game-content">
                    <?php include $template_path; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render empty arcade message
     * 
     * @return string HTML
     */
    private function render_arcade_empty() {
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 30px 25px; background: var(--gradient-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading);">🕹️ Arcade Coming Soon!</h2>
            <p style="font-size: var(--font-size-sm); margin: 0; font-family: var(--font-body);">No games available yet. Check back soon!</p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render game not found message for arcade
     * 
     * @return string HTML
     */
    private function render_arcade_game_not_found() {
        $arcade_url = remove_query_arg( 'play' );
        
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 30px 25px; background: var(--gradient-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading);">🔍 Game Not Found</h2>
            <p style="font-size: var(--font-size-sm); margin: 0 0 20px 0; font-family: var(--font-body);">This game doesn't exist or has been removed.</p>
            <a href="<?php echo esc_url( $arcade_url ); ?>" style="display: inline-block; background-color: var(--color-brown-dark); color: var(--color-cream-light); padding: 12px 30px; text-decoration: none; border-radius: var(--radius-standard); font-weight: var(--font-weight-bold); font-size: var(--font-size-sm);">Back to Arcade</a>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render login required message
     * 
     * @return string HTML
     */
    private function render_login_required() {
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div class="gurdy-message" style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 25px 20px; background: var(--gradient-cream); box-shadow: var(--glow-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading); font-size: clamp(1.25rem, 4vw, 1.5rem);">🔒 Login Required</h2>
            <p style="font-size: var(--font-size-sm); margin: 0 0 20px 0; font-family: var(--font-body);">Please log in to play Gurdy's Games and track your weekly entry!</p>
            <a href="/login/" style="display: inline-block; background-color: var(--color-brown-dark); color: var(--color-cream-light); padding: 12px 35px; text-decoration: none; border-radius: var(--radius-standard); font-weight: var(--font-weight-bold); font-size: var(--font-size-sm); font-family: var(--font-body); transition: opacity var(--transition-base);">
                Log In
            </a>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render Sunday closed message
     * 
     * @return string HTML
     */
    private function render_sunday_closed() {
        $week_manager = new GurdysGames_Week_Manager();
        $next_monday = $week_manager->get_next_week_start();
        $next_date = $week_manager->format_display_date( $next_monday );
        
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div class="gurdy-message" style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 25px 20px; background: var(--gradient-cream); box-shadow: var(--glow-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading); font-size: clamp(1.25rem, 4vw, 1.5rem);">⏸️ Winner Selection Day</h2>
            <p style="font-size: var(--font-size-sm); margin: 0 0 8px 0; font-family: var(--font-body);">Games are closed on Sundays while we pick this week's winner!</p>
            <p style="font-size: var(--font-size-sm); margin: 0; font-family: var(--font-body);"><strong>Come back <?php echo esc_html( $next_date ); ?> to play next week's game.</strong></p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render already completed message
     * 
     * @param GurdysGames_Week_Manager $week_manager Week manager instance
     * @return string HTML
     */
    private function render_already_completed( $week_manager ) {
        $next_monday = $week_manager->get_next_week_start();
        $next_date = $week_manager->format_display_date( $next_monday );
        
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div class="gurdy-message" style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 25px 20px; background: var(--gradient-cream); box-shadow: var(--glow-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading); font-size: clamp(1.25rem, 4vw, 1.5rem);">✅ You're In!</h2>
            <p style="font-size: var(--font-size-sm); margin: 0 0 8px 0; font-family: var(--font-body);">You've already completed this week's game.</p>
            <p style="font-size: var(--font-size-sm); margin: 0 0 15px 0; font-family: var(--font-body);">Your entry is locked in for the Sunday drawing.</p>
            <p style="font-size: var(--font-size-xs); margin: 0; font-family: var(--font-body);"><strong>Next game opens:</strong> <?php echo esc_html( $next_date ); ?></p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render no game available message
     * 
     * @param GurdysGames_Week_Manager $week_manager Week manager instance
     * @return string HTML
     */
    private function render_no_game_available( $week_manager ) {
        $is_sunday = $week_manager->is_sunday();
        
        ob_start();
        ?>
        <style><?php echo $this->get_transparent_bg_css(); ?></style>
        <div id="gurdy-game-area" class="gurdy-message" style="max-width: 900px; width: calc(100% - 24px); margin: 40px auto; padding: 25px 20px; background: var(--gradient-cream); box-shadow: var(--glow-cream); border: var(--stroke-medium) solid var(--color-brown-dark); border-radius: var(--radius-standard); text-align: center;">
            <?php if ( $is_sunday ) : ?>
                <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading); font-size: clamp(1.25rem, 4vw, 1.5rem);">⏸️ Winner Selection Day</h2>
                <p style="font-size: var(--font-size-sm); margin: 0 0 8px 0; font-family: var(--font-body);">Games are closed on Sundays while we pick this week's winner!</p>
                <p style="font-size: var(--font-size-sm); margin: 0; font-family: var(--font-body);"><strong>Come back tomorrow to play next week's game.</strong></p>
            <?php else : ?>
                <h2 style="color: var(--color-brown-dark); margin: 0 0 15px 0; font-family: var(--font-heading); font-size: clamp(1.25rem, 4vw, 1.5rem);">🎮 No Game This Week</h2>
                <p style="font-size: var(--font-size-sm); margin: 0; font-family: var(--font-body);">Check back soon! A new game will be available shortly.</p>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Handle AJAX game completion
     * 
     * @hooked wp_ajax_gurdy_complete_game
     * @hooked wp_ajax_nopriv_gurdy_complete_game
     */
    public function ajax_complete_game() {
        $debug_mode = $this->is_debug_mode();
        
        // Nonce verification prevents CSRF attacks
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gurdy_games_nonce' ) ) {
            wp_send_json_error( array( 
                'message' => 'Invalid security token',
                'debug_log' => 'Nonce verification failed'
            ) );
            return;
        }
        
        // Skip validation in debug mode
        if ( ! $debug_mode ) {
            if ( ! is_user_logged_in() ) {
                wp_send_json_error( array( 
                    'message' => 'You must be logged in',
                    'debug_log' => 'User authentication check failed'
                ) );
                return;
            }
        }
        
        $user_id = $debug_mode ? 0 : get_current_user_id();
        $game_type = sanitize_text_field( $_POST['game_type'] );
        $week = sanitize_text_field( $_POST['week'] );
        
        // Validate week format
        if ( ! preg_match( '/^\d{4}_\d{2}$/', $week ) ) {
            wp_send_json_error( array( 
                'message' => 'Invalid week format',
                'debug_log' => 'Week format validation failed: ' . $week
            ) );
            return;
        }
        
        // Skip business rule validation in debug mode
        if ( ! $debug_mode ) {
            $user_tracker = new GurdysGames_User_Tracker();
            if ( $user_tracker->has_completed_this_week( $user_id ) ) {
                wp_send_json_error( array( 
                    'message' => 'You already completed this week',
                    'debug_log' => 'Duplicate completion check failed'
                ) );
                return;
            }
            
            $week_manager = new GurdysGames_Week_Manager();
            if ( $week_manager->is_sunday() ) {
                wp_send_json_error( array( 
                    'message' => 'Games closed on Sundays',
                    'debug_log' => 'Sunday lockout check failed'
                ) );
                return;
            }
            
            $user_tracker->mark_game_complete( $user_id, $game_type, false );
        }
        
        wp_send_json_success( array(
            'message' => $debug_mode ? 'Debug completion - entry not recorded' : 'Game completed successfully!',
            'debug_mode' => $debug_mode,
            'game_type' => $game_type,
            'week' => $week,
            'total_wins' => $debug_mode ? 0 : get_user_meta( $user_id, 'gurdy_total_wins', true ),
            'debug_log' => $debug_mode ? 'Completion processed in debug mode - no data saved' : 'Completion recorded successfully'
        ) );
    }
}

// Register AJAX handlers
add_action( 'wp_ajax_gurdy_complete_game', array( new GurdysGames_Game_Handler(), 'ajax_complete_game' ) );
add_action( 'wp_ajax_nopriv_gurdy_complete_game', array( new GurdysGames_Game_Handler(), 'ajax_complete_game' ) );