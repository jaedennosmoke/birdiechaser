<?php
/**
 * User Tracker Class
 * Manages user game completion data and eligibility
 */

// Prevent direct file access (WordPress security requirement)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GurdysGames_User_Tracker {
    
    /**
     * Check if user can play current week's game
     * 
     * Business logic: Users get unlimited attempts until successful completion.
     * One completion per week unlocks automatic prize entry.
     * 
     * @param int $user_id User ID to check
     * @return bool True if user can play, false if already completed this week
     */
    public function can_user_play( $user_id ) {
        // Auth required for all game tracking (prevents anonymous entries)
        if ( ! $user_id || $user_id == 0 ) {
            return false;
        }
        
        // Sunday lockout enforced while team selects weekly winner
        $week_manager = new GurdysGames_Week_Manager();
        if ( $week_manager->is_sunday() ) {
            return false;
        }
        
        // One entry per user per week (duplicate prevention for fair drawings)
        return ! $this->has_completed_this_week( $user_id );
    }
    
    /**
     * Check if user completed current week's game
     * 
     * Compares stored week identifier (YYYY_WW) with current week.
     * Week changes Monday 12:00 AM Arizona time.
     * 
     * @param int $user_id User ID to check
     * @return bool True if completed, false otherwise
     */
    public function has_completed_this_week( $user_id ) {
        $week_manager = new GurdysGames_Week_Manager();
        $current_week = $week_manager->get_current_week();
        
        // Get user's last completed week (empty string if never played)
        $user_week = get_user_meta( $user_id, 'gurdy_current_week', true );
        
        // Strict comparison required (prevents type coercion issues)
        return ( $user_week === $current_week );
    }
    
    /**
     * Mark game as complete for user
     * 
     * Updates user meta and adds to eligible entries pool.
     * Debug mode allows testing without affecting prize drawings.
     * 
     * @param int    $user_id   User ID
     * @param string $game_type Type of game completed
     * @param bool   $is_debug  Whether this is a debug/test play
     * @return bool True on success
     */
    public function mark_game_complete( $user_id, $game_type, $is_debug = false ) {
        $week_manager = new GurdysGames_Week_Manager();
        $current_week = $week_manager->get_current_week();
        
        // Store week identifier for duplicate prevention check
        update_user_meta( $user_id, 'gurdy_current_week', $current_week );
        update_user_meta( $user_id, 'gurdy_completion_status', true );
        // MySQL timestamp for admin reporting and "last played" display
        update_user_meta( $user_id, 'gurdy_last_played_date', current_time( 'mysql' ) );
        
        // Lifetime stat displayed in user dashboard
        $this->increment_total_wins( $user_id );
        
        // Add to raffle pool unless debug mode (testing shouldn't affect drawings)
        if ( ! $is_debug ) {
            $this->add_eligible_entry( $user_id, $current_week );
            
            // Hook for BC Raffles weekly entry
            do_action( 'gurdy_game_completed', $user_id, $current_week );
        }
        
        return true;
    }
    
    /**
     * Increment user's total wins counter
     * 
     * Used for leaderboard display and user engagement tracking.
     * 
     * @param int $user_id User ID
     */
    public function increment_total_wins( $user_id ) {
        // Type cast to int prevents string concatenation bugs
        $total_wins = (int) get_user_meta( $user_id, 'gurdy_total_wins', true );
        $total_wins++;
        update_user_meta( $user_id, 'gurdy_total_wins', $total_wins );
    }
    
    /**
     * Get user's game statistics
     * 
     * Used by [gurdy_user_stats] shortcode for account dashboard display.
     * 
     * @param int $user_id User ID
     * @return array User stats data
     */
    public function get_user_stats( $user_id ) {
        $week_manager = new GurdysGames_Week_Manager();
        
        $stats = array(
            'total_wins'          => (int) get_user_meta( $user_id, 'gurdy_total_wins', true ),
            'completed_this_week' => $this->has_completed_this_week( $user_id ),
            'current_week'        => get_user_meta( $user_id, 'gurdy_current_week', true ),
            'last_played'         => get_user_meta( $user_id, 'gurdy_last_played_date', true ),
            // Formatted date for user-friendly display (e.g., "Monday, October 20, 2025")
            'next_play_date'      => $week_manager->format_display_date( $week_manager->get_next_week_start() ),
        );
        
        return $stats;
    }
    
    /**
     * Check if user is in debug mode
     * 
     * Debug users can test games without affecting prize drawing pool.
     * Set via user meta by site admin.
     * 
     * @param int $user_id User ID
     * @return bool True if debug mode enabled
     */
    public function is_debug_mode( $user_id ) {
        return (bool) get_user_meta( $user_id, 'gurdy_is_debug_user', true );
    }
    
    /**
     * Add user to eligible entries for prize drawing
     * 
     * Stores array of week identifiers (allows retroactive winner selection).
     * Used by admin dashboard to generate random winner from pool.
     * 
     * @param int    $user_id   User ID
     * @param string $week_identifier Week identifier (YYYY_WW format)
     */
    public function add_eligible_entry( $user_id, $week_identifier ) {
        // Get existing entries array (empty array if never played before)
        $eligible_entries = get_user_meta( $user_id, 'gurdy_eligible_entries', true );
        
        if ( ! is_array( $eligible_entries ) ) {
            $eligible_entries = array();
        }
        
        // Prevent duplicate entries for same week (shouldn't happen but failsafe)
        if ( ! in_array( $week_identifier, $eligible_entries ) ) {
            $eligible_entries[] = $week_identifier;
            update_user_meta( $user_id, 'gurdy_eligible_entries', $eligible_entries );
        }
    }
    
    /**
     * Get all eligible users for a specific week
     * 
     * Used by admin dashboard for random winner selection.
     * Excludes debug users (they never appear in eligible_entries).
     * 
     * @param string $week_identifier Week to get users for (YYYY_WW format)
     * @return array Array of user IDs
     */
    public function get_eligible_users( $week_identifier ) {
        global $wpdb;
        
        // LIKE query searches serialized array (WordPress stores arrays as serialized strings)
        $user_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT user_id 
            FROM {$wpdb->usermeta} 
            WHERE meta_key = 'gurdy_eligible_entries' 
            AND meta_value LIKE %s",
            '%' . $wpdb->esc_like( $week_identifier ) . '%'
        ) );
        
        return $user_ids;
    }
    
    /**
     * Display user statistics (for shortcode)
     * 
     * Renders HTML for [gurdy_user_stats] shortcode.
     * Shows completion status and next available game date.
     * 
     * @return string HTML output
     */
    public function display_user_stats() {
        $user_id = get_current_user_id();
        
        // Auth required for user-specific meta queries
        if ( ! $user_id ) {
            return '<p>Please log in to view your stats.</p>';
        }
        
        $stats = $this->get_user_stats( $user_id );
        
        $output = '<div class="gurdy-user-stats">';
        $output .= '<h3>Your Gurdy\'s Games Stats</h3>';
        $output .= '<p><strong>Total Wins:</strong> ' . $stats['total_wins'] . '</p>';
        
        // Show different message based on weekly completion status
        if ( $stats['completed_this_week'] ) {
            $output .= '<p><strong>This Week:</strong> ✅ Completed (Entry Submitted)</p>';
            $output .= '<p><strong>Next Game:</strong> ' . $stats['next_play_date'] . '</p>';
        } else {
            $output .= '<p><strong>This Week:</strong> Not yet completed</p>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
}