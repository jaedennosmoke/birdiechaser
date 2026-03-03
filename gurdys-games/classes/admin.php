<?php
/**
 * Admin Class
 * 
 * Manages WordPress admin interface for Gurdy's Games plugin. Provides post editor
 * meta boxes for game configuration and admin menu pages for dashboard/settings.
 * 
 * Admin Workflow:
 * 1. Create "Game Content" post via WordPress admin
 * 2. Select game template from dropdown (memory-match, gurdys-bag, etc.)
 * 3. Set week identifier (YYYY_WW format) - auto-fill available
 * 4. Configure game via JSON in meta box (validates syntax client-side)
 * 5. Mark as "active" (only ONE game active per week enforced by business logic)
 * 6. Publish post to make game available on frontend
 * 
 * Meta Boxes:
 * - Game Template: Dropdown to select which game template file to use
 * - Week Identifier: Text input for YYYY_WW format (e.g., 2025_42)
 * - Active Status: Checkbox to mark game as active for current week
 * - Game Data: Textarea for JSON configuration (structure varies by game)
 * 
 * Settings:
 * - Debug Mode: Toggle to bypass all game restrictions for testing
 * 
 * @package GurdysGames
 * @since 1.0.0
 */

// Prevent direct file access (WordPress security standard)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GurdysGames_Admin {
    
    /**
     * Initialize admin functionality
     * 
     * Registers WordPress hooks for meta boxes, save actions, and menu pages.
     * Called once during plugin bootstrap in gurdys-games.php.
     * 
     * Hook Priority: Default (10) - no conflicts with other plugins expected
     */
    public function init() {
        // Register meta boxes on post editor screen
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        
        // Save meta box data when post is saved/updated
        add_action( 'save_post_gurdy_game_content', array( $this, 'save_meta_boxes' ) );
        
        // Register admin menu pages (Dashboard, Settings)
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        
        // Register settings for options page
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        
        // Show admin notice when debug mode is active
        add_action( 'admin_notices', array( $this, 'debug_mode_notice' ) );
    }
    
    /**
     * Display admin notice when debug mode is active
     * 
     * Shows a prominent warning banner across all admin pages when debug mode
     * is enabled to prevent accidentally leaving it on in production.
     */
    public function debug_mode_notice() {
        $debug_mode = get_option( 'gurdy_debug_mode', false );
        
        if ( $debug_mode ) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p>
                    <strong>🧪 Gurdy's Games Debug Mode is Active</strong><br>
                    Game restrictions are bypassed and completions won't count toward prize entries. 
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gurdy_game_content&page=gurdy-settings' ) ); ?>">Turn off Debug Mode</a>
                </p>
            </div>
            <?php
        }
    }
    
    /**
     * Register plugin settings
     * 
     * Registers settings fields for the Settings page using WordPress Settings API.
     * This handles sanitization, saving, and retrieval automatically.
     */
    public function register_settings() {
        // Register the debug mode setting
        register_setting(
            'gurdy_settings_group',  // Option group
            'gurdy_debug_mode',      // Option name
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
                'default'           => false,
            )
        );
        
        // Add settings section
        add_settings_section(
            'gurdy_main_settings',
            'General Settings',
            array( $this, 'settings_section_callback' ),
            'gurdy-settings'
        );
        
        // Add debug mode field
        add_settings_field(
            'gurdy_debug_mode',
            'Debug Mode',
            array( $this, 'debug_mode_field_callback' ),
            'gurdy-settings',
            'gurdy_main_settings'
        );
    }
    
    /**
     * Settings section description
     */
    public function settings_section_callback() {
        echo '<p>Configure Gurdy\'s Games plugin settings.</p>';
    }
    
    /**
     * Debug mode field callback
     * 
     * Renders the checkbox input for debug mode with descriptive help text.
     */
    public function debug_mode_field_callback() {
        $debug_mode = get_option( 'gurdy_debug_mode', false );
        ?>
        <label>
            <input 
                type="checkbox" 
                name="gurdy_debug_mode" 
                value="1" 
                <?php checked( $debug_mode, true ); ?>
            />
            Enable Debug Mode
        </label>
        <p class="description">
            <strong>⚠️ Testing Mode:</strong> When enabled, all game restrictions are bypassed:
            <br>• Login not required
            <br>• Sunday lockout disabled
            <br>• Weekly completion checks skipped
            <br>• Completions don't count toward prize entries
            <br>• Console logs show detailed debugging information
            <br><br>
            <strong>Use this for:</strong> Testing games, trying new configurations, QA without affecting real users
            <br><strong>⚠️ Remember:</strong> Turn off before going live! Debug mode completions are not recorded.
        </p>
        <?php
    }
    
    /**
     * Sanitize checkbox input
     * 
     * Converts checkbox value to boolean for storage
     * 
     * @param mixed $input Raw checkbox value
     * @return bool Sanitized boolean
     */
    public function sanitize_checkbox( $input ) {
        return (bool) $input;
    }
    
    /**
     * Add admin menu pages
     * 
     * Creates submenu items under "Gurdy's Games" custom post type menu.
     * Both pages require 'manage_options' capability (Administrator role).
     * 
     * Menu Structure:
     * - Gurdy's Games (parent - auto-created by register_post_type)
     *   - All Games
     *   - Add New
     *   - Dashboard (custom - this method)
     *   - Settings (custom - this method)
     */
    public function add_admin_menu() {
        // Dashboard: Future home of weekly stats, eligible users, winner tools
        add_submenu_page(
            'edit.php?post_type=gurdy_game_content', // Parent menu slug
            'Dashboard',                              // Page title (browser tab)
            'Dashboard',                              // Menu title (sidebar)
            'manage_options',                         // Required capability
            'gurdy-dashboard',                        // Menu slug (unique ID)
            array( $this, 'render_dashboard_page' )   // Callback function
        );
        
        // Settings: Debug mode toggle and future configuration
        add_submenu_page(
            'edit.php?post_type=gurdy_game_content',
            'Settings',
            'Settings',
            'manage_options',
            'gurdy-settings',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Add meta boxes to game content post editor
     * 
     * Registers 4 meta boxes that appear in the post editor sidebar and content area.
     * Meta boxes provide UI for admins to configure game properties without touching code.
     * 
     * Box Placement:
     * - Side boxes: Template selector, week identifier, active status
     * - Normal box: JSON game data (needs more vertical space)
     * 
     * Priority: 'high' ensures boxes appear at top of their respective areas
     */
    public function add_meta_boxes() {
        // Game Template Selector (sidebar)
        // Dropdown to choose which game template file to load
        add_meta_box(
            'gurdy_game_template',                   // Unique ID
            'Game Template',                          // Box title
            array( $this, 'render_template_meta_box' ), // Callback
            'gurdy_game_content',                     // Post type
            'side',                                   // Location (sidebar)
            'high'                                    // Priority (top)
        );
        
        // Week Identifier (sidebar)
        // Text input for YYYY_WW format with auto-fill button
        add_meta_box(
            'gurdy_week_identifier',
            'Week Identifier',
            array( $this, 'render_week_meta_box' ),
            'gurdy_game_content',
            'side',
            'high'
        );
        
        // Active Status (sidebar)
        // Checkbox to mark game as active (only ONE per week should be active)
        add_meta_box(
            'gurdy_active_status',
            'Active Status',
            array( $this, 'render_active_meta_box' ),
            'gurdy_game_content',
            'side',
            'high'
        );
        
        // Game Data JSON (main content area)
        // Large textarea for JSON configuration - structure varies by game template
        add_meta_box(
            'gurdy_game_data',
            'Game Data (JSON)',
            array( $this, 'render_game_data_meta_box' ),
            'gurdy_game_content',
            'normal',                                 // Location (below editor)
            'high'
        );
    }
    
    /**
     * Render Game Template meta box
     * 
     * Displays dropdown with all available game templates. Selected value determines
     * which PHP file gets loaded from /games/ directory when game is displayed.
     * 
     * Template Files:
     * - memory-match.php: Memory/concentration card matching
     * - gurdys-bag.php: Golf club selection quiz (3 scenarios)
     * - emoji-riddle.php: Decode golf terms from emoji clues (3 riddles)
     * - quick-fire.php: Rapid-fire true/false trivia (10 questions)
     * 
     * @param WP_Post $post Current post object being edited
     */
    public function render_template_meta_box( $post ) {
        // Get currently saved template (empty string if new post)
        $current_template = get_post_meta( $post->ID, 'game_template', true );
        
        // Nonce field for security verification on save
        wp_nonce_field( 'gurdy_save_meta', 'gurdy_meta_nonce' );
        ?>
        <label for="game_template">Select Game:</label>
        <select name="game_template" id="game_template" style="width: 100%;">
            <option value="">-- Select Game --</option>
            <option value="memory-match" <?php selected( $current_template, 'memory-match' ); ?>>Birdie Memory Match</option>
            <option value="gurdys-bag" <?php selected( $current_template, 'gurdys-bag' ); ?>>What's in Gurdy's Bag?</option>
            <option value="emoji-riddle" <?php selected( $current_template, 'emoji-riddle' ); ?>>Golf Emoji Riddle</option>
            <option value="quick-fire" <?php selected( $current_template, 'quick-fire' ); ?>>Quick Fire Golf Facts</option>
            <option value="catch-gurdy" <?php selected( $current_template, 'catch-gurdy' ); ?>>Catch Gurdy!</option>
            <option value="puzzle-drop" <?php selected( $current_template, 'puzzle-drop' ); ?>>Puzzle Drop</option>
            <option value="spot-the-difference" <?php selected( $current_template, 'spot-the-difference' ); ?>>Spot the Difference</option>
            <option value="zoom-enhance" <?php selected( $current_template, 'zoom-enhance' ); ?>>Zoom & Enhance</option>
        </select>
        <?php
    }
    
    /**
     * Render Week Identifier meta box
     * 
     * Text input for week identifier in YYYY_WW format (ISO week standard).
     * Includes "Use Current Week" button for convenience - auto-fills with current week.
     * 
     * Week Format Examples:
     * - 2025_01: First week of 2025 (starts Monday)
     * - 2025_42: 42nd week of 2025 (October)
     * - 2025_52: Last full week of 2025
     * 
     * Validation: Format validated on save (regex pattern in save_meta_boxes method)
     * 
     * @param WP_Post $post Current post object being edited
     */
    public function render_week_meta_box( $post ) {
        $week_manager = new GurdysGames_Week_Manager();
        $current_week = $week_manager->get_current_week(); // e.g., "2025_42"
        $saved_week = get_post_meta( $post->ID, 'week_identifier', true );
        ?>
        <label for="week_identifier">Week (YYYY_WW):</label>
        <input 
            type="text" 
            name="week_identifier" 
            id="week_identifier" 
            value="<?php echo esc_attr( $saved_week ); ?>" 
            style="width: 100%;" 
            placeholder="<?php echo esc_attr( $current_week ); ?>" 
        />
        
        <!-- Auto-fill button: Populates field with current week -->
        <p style="margin: 10px 0 0 0;">
            <button 
                type="button" 
                class="button" 
                onclick="document.getElementById('week_identifier').value='<?php echo esc_js( $current_week ); ?>'"
            >
                Use Current Week
            </button>
        </p>
        
        <!-- Helper text: Shows current week for reference -->
        <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
            Current week: <?php echo esc_html( $current_week ); ?>
        </p>
        <?php
    }
    
    /**
     * Render Active Status meta box
     * 
     * Checkbox to mark game as "active" for the current week. Frontend shortcode
     * queries for active game matching current week identifier.
     * 
     * Business Rule: Only ONE game should be active per week
     * - Not enforced in code (admin responsibility)
     * - Warning message displays to remind admin
     * - Multiple active games = last one wins (ORDER BY post_id DESC in query)
     * 
     * Use Cases:
     * - Mark as active: Game appears on frontend via [gurdy_current_game]
     * - Uncheck: Game hidden (draft state or future week)
     * - Schedule future weeks: Create posts with future week identifiers, uncheck active
     * 
     * @param WP_Post $post Current post object being edited
     */
    public function render_active_meta_box( $post ) {
        // Get saved value: '1' = active, '' or '0' = inactive
        $is_active = get_post_meta( $post->ID, 'is_active', true );
        ?>
        <label>
            <input 
                type="checkbox" 
                name="is_active" 
                value="1" 
                <?php checked( $is_active, '1' ); ?> 
            />
            Mark as Active Game
        </label>
        
        <!-- Warning: Remind admin only ONE game per week should be active -->
        <p style="margin: 10px 0 0 0; font-size: 12px; color: #d63638;">
            <strong>Warning:</strong> Only ONE game can be active per week.
        </p>
        <?php
    }
    
    /**
     * Render Game Data JSON meta box
     * 
     * Large textarea for JSON configuration specific to selected game template.
     * Each game template expects different JSON structure (see game file headers).
     * 
     * Includes client-side JSON validator - parses JSON and shows error message
     * if syntax invalid. Validation is cosmetic (no server-side enforcement).
     * 
     * JSON Examples by Game:
     * 
     * memory-match:
     * {
     *   "time_limit": 60,
     *   "card_pairs": [{"icon": "🐦", "name": "Birdie"}]
     * }
     * 
     * gurdys-bag:
     * {
     *   "scenarios": [{
     *     "scenario": "Question text",
     *     "options": [{"text": "Answer", "icon": "🏌️", "correct": true}],
     *     "explanation": "Why this is correct"
     *   }]
     * }
     * 
     * emoji-riddle:
     * {
     *   "riddles": [{
     *     "emojis": "🐦⛳",
     *     "question": "What's this?",
     *     "options": [{"text": "Birdie", "correct": true}],
     *     "explanation": "Bird + Flag!"
     *   }]
     * }
     * 
     * quick-fire:
     * {
     *   "time_per_question": 5,
     *   "passing_score": 8,
     *   "questions": [{
     *     "statement": "True/false statement",
     *     "answer": true,
     *     "explanation": "Why it's true/false"
     *   }]
     * }
     * 
     * @param WP_Post $post Current post object being edited
     */
    public function render_game_data_meta_box( $post ) {
        $game_data = get_post_meta( $post->ID, 'game_data', true );
        ?>
        <p>Enter game-specific data in JSON format:</p>
        
        <!-- Monospace font for better JSON readability -->
        <textarea 
            name="game_data" 
            id="game_data" 
            rows="15" 
            style="width: 100%; font-family: monospace; font-size: 13px;"
        ><?php echo esc_textarea( $game_data ); ?></textarea>
        
        <!-- Client-side JSON validator -->
        <p style="margin: 10px 0 0 0;">
            <button type="button" class="button" id="validate_json">
                Validate JSON
            </button>
            <span id="json_status" style="margin-left: 10px;"></span>
        </p>
        
        <script>
        /**
         * Client-side JSON validator
         * 
         * Attempts to parse JSON from textarea. Shows green checkmark if valid,
         * red error message if invalid. Does NOT prevent saving invalid JSON.
         * 
         * Why not enforce valid JSON?
         * - Admin may want to save work-in-progress
         * - Invalid JSON fails gracefully (game shows fallback demo data)
         * - Easier to debug with visible syntax error than lost work
         */
        document.getElementById('validate_json').addEventListener('click', function() {
            var jsonText = document.getElementById('game_data').value;
            var statusSpan = document.getElementById('json_status');
            
            try {
                JSON.parse(jsonText);
                statusSpan.innerHTML = '<span style="color: green;">✓ Valid JSON</span>';
            } catch (e) {
                statusSpan.innerHTML = '<span style="color: red;">✗ Invalid JSON: ' + e.message + '</span>';
            }
        });
        </script>
        <?php
    }
    
    /**
     * Save meta box data
     * 
     * Handles POST request when admin saves/updates a game content post.
     * Performs security checks, validates input, and updates post meta.
     * 
     * Security Checks (in order):
     * 1. Nonce verification (CSRF protection)
     * 2. Autosave detection (skip during auto-saves)
     * 3. Capability check (user can edit this post)
     * 
     * Saved Meta Keys:
     * - game_template: Template filename (e.g., "memory-match")
     * - week_identifier: Week in YYYY_WW format
     * - is_active: Boolean stored as '1' or '0' string
     * - game_data: JSON string (unsanitized to preserve structure)
     * 
     * Note: wp_kses_post() allows JSON through because it permits quotes/brackets.
     * For stricter sanitization, consider wp_strip_all_tags() with custom validation.
     * 
     * @param int $post_id ID of post being saved
     */
    public function save_meta_boxes( $post_id ) {
        // Security Check 1: Nonce verification (prevents CSRF attacks)
        if ( ! isset( $_POST['gurdy_meta_nonce'] ) || ! wp_verify_nonce( $_POST['gurdy_meta_nonce'], 'gurdy_save_meta' ) ) {
            return;
        }
        
        // Security Check 2: Skip autosaves (prevents duplicate/partial saves)
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        
        // Security Check 3: Capability check (user must have edit permission)
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Save game template (sanitized as simple text)
        if ( isset( $_POST['game_template'] ) ) {
            update_post_meta( 
                $post_id, 
                'game_template', 
                sanitize_text_field( $_POST['game_template'] ) 
            );
        }
        
        // Save week identifier (sanitized as simple text - format validation in game-handler.php)
        if ( isset( $_POST['week_identifier'] ) ) {
            update_post_meta( 
                $post_id, 
                'week_identifier', 
                sanitize_text_field( $_POST['week_identifier'] ) 
            );
        }
        
        // Save active status (checkbox: checked = '1', unchecked = '0')
        $is_active = isset( $_POST['is_active'] ) ? '1' : '0';
        update_post_meta( $post_id, 'is_active', $is_active );
        
        // Save game data JSON (wp_kses_post allows quotes/brackets needed for JSON)
        // Note: Invalid JSON won't break site - games have fallback demo data
        if ( isset( $_POST['game_data'] ) ) {
            update_post_meta( 
                $post_id, 
                'game_data', 
                wp_kses_post( $_POST['game_data'] ) 
            );
        }
    }
    
    /**
     * Render dashboard page
     * 
     * Placeholder for future dashboard implementation. Will display:
     * - Current week identifier and date range
     * - Active game title and template
     * - Total eligible users for current week
     * - Winner selection tool (random user from eligible pool)
     * - Quick stats: Total plays, completion rate, popular games
     * 
     * Implementation Priority: Phase 2 (after core game functionality stable)
     */
    public function render_dashboard_page() {
        ?>
        <div class="wrap">
            <h1>Gurdy's Games Dashboard</h1>
            <p>Dashboard coming soon! This will show current week stats and eligible users.</p>
        </div>
        <?php
    }
    
    /**
     * Render settings page
     * 
     * Displays plugin configuration options using WordPress Settings API.
     * Currently includes debug mode toggle for testing without affecting raffle.
     * 
     * Future Settings:
     * - Email notification settings (winner announcements, completion receipts)
     * - Timezone override (default: America/Phoenix)
     * - Prize pool configuration (name, value, image)
     * - Custom Sunday lockout message
     */
    public function render_settings_page() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Get debug mode status for display
        $debug_mode = get_option( 'gurdy_debug_mode', false );
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            
            <?php
            // Show success message if settings were just saved
            if ( isset( $_GET['settings-updated'] ) ) {
                add_settings_error(
                    'gurdy_messages',
                    'gurdy_message',
                    'Settings Saved',
                    'updated'
                );
            }
            
            // Display any settings errors/updates
            settings_errors( 'gurdy_messages' );
            ?>
            
            <?php if ( $debug_mode ) : ?>
                <div class="notice notice-warning" style="padding: 15px; margin: 20px 0; border-left: 4px solid #ffb900;">
                    <h2 style="margin-top: 0;">🧪 Debug Mode is Currently Active</h2>
                    <p style="font-size: 14px; line-height: 1.6;">
                        <strong>What this means:</strong>
                        <br>• All game restrictions are bypassed (login, Sunday lockout, weekly limits)
                        <br>• Game completions will NOT count toward prize entries
                        <br>• Console logs will show detailed debugging information
                        <br>• A yellow banner appears at the top of game pages
                        <br><br>
                        <strong>⚠️ Remember to disable debug mode before going live!</strong>
                    </p>
                </div>
            <?php endif; ?>
            
            <form action="options.php" method="post">
                <?php
                // Output security fields for the registered setting
                settings_fields( 'gurdy_settings_group' );
                
                // Output setting sections and their fields
                do_settings_sections( 'gurdy-settings' );
                
                // Output save button
                submit_button( 'Save Settings' );
                ?>
            </form>
            
            <hr style="margin: 40px 0;">
            
            <h2>Testing Instructions</h2>
            <div style="background: #f0f0f1; padding: 20px; border-radius: 4px; max-width: 800px;">
                <h3 style="margin-top: 0;">How to Test Games with Debug Mode:</h3>
                <ol style="line-height: 1.8;">
                    <li><strong>Enable Debug Mode</strong> using the checkbox above</li>
                    <li><strong>Visit your game page</strong> (page with [gurdy_current_game] shortcode)</li>
                    <li><strong>Open Browser Console</strong> (F12 → Console tab)</li>
                    <li><strong>Play the game</strong> - restrictions are bypassed</li>
                    <li><strong>Complete the game</strong> - entry won't be recorded</li>
                    <li><strong>Check console logs</strong> for detailed debugging info</li>
                    <li><strong>Disable Debug Mode</strong> when done testing</li>
                </ol>
                
                <h3>What You'll See in Console:</h3>
                <pre style="background: white; padding: 15px; border: 1px solid #ddd; border-radius: 4px; font-family: monospace; font-size: 13px; overflow-x: auto;">[Gurdy Debug] Mode: ACTIVE - Restrictions bypassed
[Gurdy] Querying for active game - Week: 2025_44
[Gurdy] Active game found: "Week Test - Memory Match"
[Gurdy] Loading game template: "memory-match"
[Gurdy] Game data loaded successfully</pre>
            </div>
        </div>
        <?php
    }
}