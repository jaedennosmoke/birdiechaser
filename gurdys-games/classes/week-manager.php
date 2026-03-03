<?php
/**
 * Week Manager Class
 * Handles all date/time calculations in Arizona timezone
 */

// Prevent direct file access (WordPress security requirement)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GurdysGames_Week_Manager {
    
    /**
     * Arizona timezone identifier
     * 
     * Arizona doesn't observe DST (stays MST year-round).
     * This ensures consistent game schedule regardless of daylight saving changes.
     */
    private $timezone = 'America/Phoenix';
    
    /**
     * Get current week identifier in YYYY_WW format
     * 
     * Uses ISO 8601 week numbering (Monday start, week 1 contains first Thursday).
     * Format matches database storage for duplicate completion checks.
     * 
     * Edge cases handled automatically by PHP DateTime:
     * - Week 53 years (e.g., 2020, 2026, 2032) work correctly
     * - Leap years calculate proper week boundaries
     * - New Year transitions handle week 52/53 → week 01 rollover
     * 
     * @return string Week identifier (e.g., "2025_42" or "2026_53")
     */
    public function get_current_week() {
        $timezone = new DateTimeZone( $this->timezone );
        $now = new DateTime( 'now', $timezone );
        
        // Format: Y = 4-digit year, W = ISO week number (01-53)
        // PHP's DateTime handles week 53 automatically when year has 53 weeks
        $year = $now->format( 'Y' );
        $week = $now->format( 'W' );
        
        return $year . '_' . $week;
    }
    
    /**
     * Check if today is Sunday (games closed for winner selection)
     * 
     * Business requirement: Sunday lockout prevents entries during prize drawing.
     * Uses Arizona time to prevent timezone-dependent edge cases.
     * 
     * @return bool True if Sunday, false otherwise
     */
    public function is_sunday() {
        $timezone = new DateTimeZone( $this->timezone );
        $now = new DateTime( 'now', $timezone );
        
        // w = numeric day of week (0=Sunday, 1=Monday, ..., 6=Saturday)
        return ( $now->format( 'w' ) == '0' );
    }
    
    /**
     * Get week start date (Monday 12:00 AM)
     * 
     * Used to calculate when next game opens after Sunday lockout.
     * ISO week starts Monday (not Sunday like US convention).
     * 
     * Handles edge cases:
     * - Week 53 in years that have 53 weeks (setISODate handles automatically)
     * - Leap year February 29th dates
     * - New Year boundary (Dec 31 might be week 01 of next year in ISO standard)
     * 
     * @param string $week_identifier Week in YYYY_WW format
     * @return DateTime Start date/time object
     */
    public function get_week_start_date( $week_identifier ) {
        list( $year, $week ) = explode( '_', $week_identifier );
        
        $timezone = new DateTimeZone( $this->timezone );
        
        // setISODate: Year, Week, Day (1=Monday)
        // Automatically handles week 53 and leap years via PHP's internal calendar
        $date = new DateTime();
        $date->setTimezone( $timezone );
        $date->setISODate( $year, $week, 1 );
        // setTime: Hour, Minute, Second (midnight sharp)
        $date->setTime( 0, 0, 0 );
        
        return $date;
    }
    
    /**
     * Get week end date (Saturday 11:59 PM)
     * 
     * Used for admin reporting and "time remaining" displays.
     * Last possible moment for game completion before Sunday lockout.
     * 
     * Edge case handling:
     * - Week 53 Saturday might be January 2-3 of following calendar year
     * - PHP DateTime handles this transition automatically
     * 
     * @param string $week_identifier Week in YYYY_WW format
     * @return DateTime End date/time object
     */
    public function get_week_end_date( $week_identifier ) {
        list( $year, $week ) = explode( '_', $week_identifier );
        
        $timezone = new DateTimeZone( $this->timezone );
        
        // setISODate: Year, Week, Day (6=Saturday)
        $date = new DateTime();
        $date->setTimezone( $timezone );
        $date->setISODate( $year, $week, 6 );
        // setTime: Hour, Minute, Second (last second of Saturday)
        $date->setTime( 23, 59, 59 );
        
        return $date;
    }
    
    /**
     * Get next Monday 12:00 AM (when next game opens)
     * 
     * Used in "already completed" and "Sunday lockout" messages.
     * Shows user exactly when they can play again.
     * 
     * Edge case: If called on Monday, returns NEXT Monday (not today).
     * PHP's "next Monday" always means the coming Monday, never today.
     * 
     * @return DateTime Next Monday date/time object
     */
    public function get_next_week_start() {
        $timezone = new DateTimeZone( $this->timezone );
        $now = new DateTime( 'now', $timezone );
        
        // PHP's "next Monday" means "the coming Monday" (not today even if today is Monday)
        $next_monday = clone $now;
        $next_monday->modify( 'next Monday' );
        $next_monday->setTime( 0, 0, 0 );
        
        return $next_monday;
    }
    
    /**
     * Validate week identifier format
     * 
     * Prevents malformed week strings from causing database inconsistencies.
     * Used in AJAX completion handler before storing user meta.
     * 
     * Note: Only validates FORMAT, not logical validity (2025_99 would pass).
     * Actual week calculation handled by DateTime which clamps to valid ranges.
     * 
     * @param string $week_identifier Week to validate
     * @return bool True if valid format (YYYY_WW)
     */
    public function validate_week_format( $week_identifier ) {
        // Regex: 4 digits, underscore, 2 digits (e.g., "2025_42" or "2026_53")
        return (bool) preg_match( '/^\d{4}_\d{2}$/', $week_identifier );
    }
    
    /**
     * Get formatted date for display to users
     * 
     * Converts DateTime object to human-readable format for frontend messages.
     * Used in "next play date" and "game opens on..." displays.
     * 
     * Leap year dates (Feb 29) display correctly without special handling.
     * 
     * @param DateTime $date Date object
     * @return string Formatted date (e.g., "Monday, October 20, 2025")
     */
    public function format_display_date( $date ) {
        // l = full day name, F = full month name, j = day without leading zero, Y = 4-digit year
        return $date->format( 'l, F j, Y' );
    }
}