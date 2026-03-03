<?php
/**
 * Catch Gurdy Game Template
 * 
 * Tap/reaction game where users click Gurdy as he appears randomly on screen.
 * Decoys (golf balls, flags, fake targets) appear to distract but don't penalize.
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * Mobile Optimizations:
 * - touch-action: manipulation eliminates 300ms tap delay
 * - Minimum 60px tap targets (Apple recommends 44px minimum)
 * - Pointer events for unified mouse/touch handling
 * - Visual feedback on all interactions
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Catch Gurdy!",
 *     "short_description": "Tap Gurdy before he escapes!",
 *     "instructions": "Gurdy will appear randomly around the screen...",
 *     "entry_criteria": "Catch Gurdy 10 times within 30 seconds.",
 *     "success_message": "You caught Gurdy! You're in the pot!",
 *     "failure_message": "Gurdy got away! Try again."
 *   },
 *   "settings": {
 *     "time_limit": 30,
 *     "catches_required": 10,
 *     "gurdy_visible_time": 1200,
 *     "min_spawn_delay": 400,
 *     "max_spawn_delay": 900
 *   }
 * }
 * 
 * Asset Requirements (easy swap):
 * - Gurdy sprite: PNG with transparency, any size (displayed at 70-80px)
 * - Decoy assets: Replace SVG generators with <img> tags pointing to your PNGs
 * - Recommended format: PNG with transparency, 80-120px source size
 * 
 * @package GurdysGames
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =============================================================================
// VALIDATE JSON DATA
// =============================================================================

$has_valid_data = (
    ! empty( $game_data ) &&
    isset( $game_data['meta'] ) &&
    isset( $game_data['settings'] )
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code> and <code>settings</code> objects.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta     = $game_data['meta'];
$settings = $game_data['settings'];

// Default settings with fallbacks
$time_limit        = isset( $settings['time_limit'] ) ? (int) $settings['time_limit'] : 30;
$catches_required  = isset( $settings['catches_required'] ) ? (int) $settings['catches_required'] : 10;
$gurdy_visible     = isset( $settings['gurdy_visible_time'] ) ? (int) $settings['gurdy_visible_time'] : 1200;
$min_spawn         = isset( $settings['min_spawn_delay'] ) ? (int) $settings['min_spawn_delay'] : 400;
$max_spawn         = isset( $settings['max_spawn_delay'] ) ? (int) $settings['max_spawn_delay'] : 900;

// Asset URLs - use provided URLs or fallback to plugin directory
$gurdy_sprite = isset( $settings['gurdy_sprite'] ) ? $settings['gurdy_sprite'] : GURDY_PLUGIN_URL . 'assets/gurdy-sprite-tall-300px.png';

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'     => $meta,
    'settings' => array(
        'time_limit'        => $time_limit,
        'catches_required'  => $catches_required,
        'gurdy_visible'     => $gurdy_visible,
        'min_spawn'         => $min_spawn,
        'max_spawn'         => $max_spawn,
        'gurdy_sprite'      => $gurdy_sprite,
    ),
);
?>

<style>
    /* ===========================================
       CATCH GURDY - Mobile-First Game Styles
       Uses BirdieChaser design system tokens
       =========================================== */
    
    .cg-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .cg-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .cg-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .cg-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .cg-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .cg-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    /* ===========================================
       UNIFIED HUD BAR
       Single consolidated info bar with timer + progress
       =========================================== */
    .cg-hud {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
        padding: 10px 12px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
    }

    /* Timer - left side, prominent */
    .cg-timer {
        font-size: clamp(1.3rem, 4vw, 1.5rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        min-width: 48px;
        text-align: center;
        line-height: 1;
        flex-shrink: 0;
    }

    .cg-timer.warning {
        color: #dc2626;
        animation: cgTimerPulse 0.6s ease-in-out infinite;
    }

    /* Progress bar container - takes remaining space */
    .cg-progress-wrapper {
        flex: 1;
        position: relative;
    }

    /* The actual progress bar track */
    .cg-progress-bar {
        position: relative;
        width: 100%;
        height: 28px;
        background: var(--color-cream-medium);
        border: 2px solid var(--color-brown-dark);
        border-radius: 14px;
        overflow: hidden;
    }

    /* Progress fill */
    .cg-progress-fill {
        position: absolute;
        top: 0;
        left: 0;
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, 
            #4CAF50 0%, 
            #66BB6A 50%, 
            #81C784 100%
        );
        border-radius: 12px;
        transition: width 0.3s ease-out;
    }

    /* Counter text INSIDE the progress bar */
    .cg-progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: clamp(0.8rem, 2.5vw, 0.9rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        text-shadow: 0 0 3px rgba(255,255,255,0.8);
        z-index: 2;
        white-space: nowrap;
    }

    /* When bar is mostly filled, text should be white */
    .cg-progress-bar.filled .cg-progress-text {
        color: #fff;
        text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    }

    /* Glow effect when progress increases */
    .cg-progress-fill.pulse {
        animation: cgProgressPulse 0.4s ease-out;
    }

    /* Celebration state when complete */
    .cg-progress-fill.complete {
        background: linear-gradient(90deg, 
            var(--color-yellow-bright) 0%, 
            #FFD700 50%, 
            #FFC107 100%
        );
        animation: cgProgressComplete 0.6s ease-out;
    }

    /* ===========================================
       GAME ARENA - Where targets spawn
       Key mobile optimizations applied here
       =========================================== */
    .cg-arena {
        position: relative;
        width: 100%;
        height: 300px;
        /* Golf course gradient background */
        background: 
            linear-gradient(180deg, 
                #87CEEB 0%,      /* Sky blue */
                #7EC8E3 30%,     /* Lighter sky */
                #98D8AA 50%,     /* Light grass */
                #4CAF50 70%,     /* Medium grass */
                #388E3C 100%     /* Dark grass/rough */
            );
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        overflow: hidden;
        margin-bottom: 20px;
        cursor: crosshair;
        /* CRITICAL: Prevents 300ms tap delay on mobile */
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        -webkit-touch-callout: none;
        user-select: none;
    }

    /* Decorative grass texture overlay */
    .cg-arena::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 50%;
        background: 
            radial-gradient(circle at 20% 80%, rgba(46, 125, 50, 0.3) 0%, transparent 20%),
            radial-gradient(circle at 60% 90%, rgba(46, 125, 50, 0.2) 0%, transparent 15%),
            radial-gradient(circle at 80% 70%, rgba(46, 125, 50, 0.25) 0%, transparent 18%);
        pointer-events: none;
    }

    /* ===========================================
       TARGET STYLES - Gurdy & Decoys
       Minimum 60px for comfortable mobile tapping
       =========================================== */
    .cg-target {
        position: absolute;
        width: 65px;
        height: 65px;
        cursor: pointer;
        z-index: 10;
        /* CRITICAL: Eliminates 300ms delay per-element */
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        /* Prevent text selection on long press */
        user-select: none;
        -webkit-user-select: none;
    }

    /* Gurdy-specific styling */
    .cg-target.gurdy {
        animation: cgBobble 0.5s ease-in-out infinite;
    }

    .cg-target.gurdy img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        /* Preserve pixel art crispness */
        image-rendering: pixelated;
        image-rendering: crisp-edges;
        pointer-events: none;
        /* Drop shadow for visibility on grass */
        filter: drop-shadow(2px 3px 3px rgba(0,0,0,0.3));
    }

    /* Visual feedback on tap - scale down briefly */
    .cg-target.gurdy.tapped {
        animation: cgTapped 0.15s ease-out;
    }

    /* Decoy styling */
    .cg-target.decoy {
        opacity: 0.95;
        animation: cgDecoyFloat 1.8s ease-in-out infinite;
    }

    .cg-target.decoy svg {
        width: 100%;
        height: 100%;
        filter: drop-shadow(1px 2px 2px rgba(0,0,0,0.2));
        pointer-events: none;
    }

    /* Decoy tap feedback */
    .cg-target.decoy.tapped {
        animation: cgDecoyTapped 0.3s ease-out forwards;
    }

    /* Spawn animation */
    .cg-target.spawning {
        animation: cgSpawn 0.2s ease-out forwards;
    }

    /* ===========================================
       CATCH EFFECT - "+1!" burst on successful tap
       =========================================== */
    .cg-catch-effect {
        position: absolute;
        width: 90px;
        height: 90px;
        pointer-events: none;
        z-index: 20;
    }

    .cg-catch-effect .burst {
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: radial-gradient(circle, 
            var(--color-yellow-bright) 0%, 
            rgba(255, 215, 0, 0.6) 40%,
            transparent 70%
        );
        animation: cgBurst 0.5s ease-out forwards;
    }

    .cg-catch-effect .text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: 1.4rem;
        color: var(--color-brown-dark);
        text-shadow: 0 1px 2px rgba(255,255,255,0.8);
        white-space: nowrap;
        animation: cgTextPop 0.5s ease-out forwards;
    }

    /* ===========================================
       DECOY TAP EFFECT - "Nope!" puff
       =========================================== */
    .cg-miss-effect {
        position: absolute;
        width: 80px;
        height: 80px;
        pointer-events: none;
        z-index: 20;
    }

    .cg-miss-effect .puff {
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: radial-gradient(circle, 
            rgba(180, 180, 180, 0.9) 0%, 
            rgba(200, 200, 200, 0.5) 40%,
            transparent 70%
        );
        animation: cgPuff 0.4s ease-out forwards;
    }

    .cg-miss-effect .nope-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: 1rem;
        color: #666;
        text-shadow: 0 1px 1px rgba(255,255,255,0.8);
        white-space: nowrap;
        animation: cgNopePop 0.4s ease-out forwards;
    }

    /* ===========================================
       CONTROLS & BUTTONS
       =========================================== */
    .cg-controls {
        text-align: center;
        margin-top: 20px;
    }

    .cg-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-bold);
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        text-transform: uppercase;
        color: var(--color-cream-light);
        background: var(--color-brown-dark);
        border: none;
        border-radius: var(--radius-standard);
        padding: 14px 35px;
        cursor: pointer;
        margin: 6px;
        transition: opacity 0.2s ease, transform 0.1s ease;
        /* Mobile tap optimization */
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    @media (hover: hover) {
        .cg-btn:hover {
            opacity: 0.9;
        }
    }

    .cg-btn:focus {
        outline: none;
    }

    .cg-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .cg-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    /* ===========================================
       RESULTS DISPLAY
       =========================================== */
    .cg-results {
        padding: 28px 20px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .cg-results.success {
        background: #f2daa0;
    }

    .cg-results.warning {
        background: #f2daa0;
    }

    .cg-result-icon {
        font-size: clamp(2.5rem, 10vw, 3.5rem);
        margin: 0 0 12px 0;
    }

    .cg-score {
        font-size: clamp(1.5rem, 6vw, 2rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        font-family: var(--font-heading);
    }

    .cg-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    .cg-hidden {
        display: none;
    }

    /* ===========================================
       ANIMATIONS
       =========================================== */
    @keyframes cgTimerPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.12); }
    }

    @keyframes cgProgressPulse {
        0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.6); }
        50% { box-shadow: 0 0 8px 4px rgba(76, 175, 80, 0.4); }
        100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
    }

    @keyframes cgProgressComplete {
        0% { transform: scaleY(1); }
        50% { transform: scaleY(1.15); }
        100% { transform: scaleY(1); }
    }

    @keyframes cgBobble {
        0%, 100% { transform: translateY(0) rotate(-2deg); }
        50% { transform: translateY(-6px) rotate(2deg); }
    }

    @keyframes cgDecoyFloat {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        50% { transform: translateY(-4px) rotate(3deg); }
    }

    @keyframes cgSpawn {
        0% { transform: scale(0) rotate(-10deg); opacity: 0; }
        60% { transform: scale(1.15) rotate(5deg); }
        100% { transform: scale(1) rotate(0deg); opacity: 1; }
    }

    @keyframes cgTapped {
        0% { transform: scale(1); }
        50% { transform: scale(0.85); }
        100% { transform: scale(0); opacity: 0; }
    }

    @keyframes cgDecoyTapped {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.1) rotate(10deg); }
        100% { transform: scale(0.5) rotate(20deg); opacity: 0; }
    }

    @keyframes cgBurst {
        0% { transform: scale(0.3); opacity: 1; }
        100% { transform: scale(1.8); opacity: 0; }
    }

    @keyframes cgTextPop {
        0% { transform: translate(-50%, -50%) scale(0.5); opacity: 1; }
        50% { transform: translate(-50%, -80%) scale(1.2); }
        100% { transform: translate(-50%, -120%) scale(1); opacity: 0; }
    }

    @keyframes cgPuff {
        0% { transform: scale(0.5); opacity: 1; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    @keyframes cgNopePop {
        0% { transform: translate(-50%, -50%) scale(0.8); opacity: 1; }
        50% { transform: translate(-50%, -70%) scale(1.1); }
        100% { transform: translate(-50%, -90%) scale(1); opacity: 0; }
    }

    @media (prefers-reduced-motion: reduce) {
        .cg-target.gurdy,
        .cg-target.decoy,
        .cg-timer.warning,
        .cg-progress-fill.pulse,
        .cg-progress-fill.complete { animation: none; }
    }

    /* Tablet and up */
    @media (min-width: 640px) {
        .cg-title { font-size: 1.4rem; margin-bottom: 8px; }
        .cg-instructions { padding: 18px; }
        .cg-arena { height: 350px; }
        .cg-target { width: 75px; height: 75px; }
    }
</style>

<!-- Game Title & Description -->
<h2 class="cg-title" id="cgTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="cg-subtitle" id="cgSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="cg-instructions" id="cgInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- Unified HUD Bar (hidden until game starts) -->
<div class="cg-hud cg-hidden" id="cgHud">
    <div class="cg-timer" id="cgTimer"><?php echo esc_html( $time_limit ); ?>s</div>
    <div class="cg-progress-wrapper">
        <div class="cg-progress-bar" id="cgProgressBar">
            <div class="cg-progress-fill" id="cgProgressFill"></div>
            <span class="cg-progress-text" id="cgProgressText">0 / <?php echo esc_html( $catches_required ); ?></span>
        </div>
    </div>
</div>

<!-- Game Arena (hidden until game starts) -->
<div class="cg-arena cg-hidden" id="cgArena">
    <!-- Targets spawn here dynamically -->
</div>

<!-- Results (hidden until game ends) -->
<div id="cgResults" class="cg-results cg-hidden">
    <div class="cg-result-icon" id="cgResultIcon"></div>
    <div class="cg-score" id="cgScore"></div>
    <div class="cg-message" id="cgMessage"></div>
</div>

<!-- Controls -->
<div class="cg-controls">
    <button class="cg-btn" id="cgStartBtn">Start Catching!</button>
    <button class="cg-btn secondary cg-hidden" id="cgRetryBtn">Try Again</button>
</div>

<script>
(function() {
    'use strict';
    
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    const config = <?php echo wp_json_encode( $js_config ); ?>;
    
    // ===========================================
    // GAME STATE
    // ===========================================
    
    const state = {
        catches: 0,
        required: config.settings.catches_required,
        timeLimit: config.settings.time_limit,
        timeLeft: 0,
        active: false,
        targets: [],
        timer: null,
        spawnTimer: null,
        lastPosition: null
    };

    // ===========================================
    // DOM REFERENCES
    // ===========================================
    
    const $ = id => document.getElementById(id);
    const arena = $('cgArena');
    const hud = $('cgHud');
    const progressBar = $('cgProgressBar');
    const progressFill = $('cgProgressFill');
    const progressText = $('cgProgressText');

    // ===========================================
    // HAPTIC FEEDBACK
    // ===========================================
    
    const HAPTIC = {
        catch: 25,
        gameStart: 15,
        win: [50, 30, 50]
    };

    function haptic(pattern) {
        if (navigator.vibrate) {
            navigator.vibrate(pattern);
        }
    }

    // ===========================================
    // DECOY SVG GENERATORS
    // ===========================================

    function createGolfBallSVG() {
        return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg">
            <circle cx="40" cy="40" r="28" fill="#FAFAFA"/>
            <circle cx="40" cy="40" r="26" fill="#F5F5F5"/>
            <circle cx="32" cy="32" r="3" fill="#E0E0E0"/>
            <circle cx="48" cy="32" r="3" fill="#E0E0E0"/>
            <circle cx="40" cy="45" r="3" fill="#E0E0E0"/>
            <circle cx="30" cy="45" r="2" fill="#E0E0E0"/>
            <circle cx="50" cy="45" r="2" fill="#E0E0E0"/>
            <circle cx="35" cy="55" r="2" fill="#E0E0E0"/>
            <circle cx="45" cy="55" r="2" fill="#E0E0E0"/>
            <ellipse cx="40" cy="72" rx="15" ry="4" fill="#228B22" opacity="0.3"/>
        </svg>`;
    }

    function createGolfFlagSVG() {
        return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg">
            <rect x="38" y="15" width="4" height="55" fill="#8B4513" rx="2"/>
            <path d="M42 15 L70 25 L42 35 Z" fill="#DC143C"/>
            <path d="M42 15 L70 25 L42 35 Z" fill="url(#flagShine)" opacity="0.3"/>
            <defs>
                <linearGradient id="flagShine" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style="stop-color:white"/>
                    <stop offset="100%" style="stop-color:transparent"/>
                </linearGradient>
            </defs>
            <ellipse cx="40" cy="72" rx="18" ry="6" fill="#2E7D32" opacity="0.7"/>
        </svg>`;
    }

    function createGolfTeeSVG() {
        return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg">
            <path d="M35 22 L45 22 L43 62 L37 62 Z" fill="#DEB887"/>
            <ellipse cx="40" cy="20" rx="10" ry="5" fill="#D2B48C"/>
            <ellipse cx="40" cy="65" rx="8" ry="4" fill="#228B22" opacity="0.5"/>
        </svg>`;
    }

    function createBunkerSVG() {
        return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="40" cy="50" rx="30" ry="20" fill="#F4D03F" opacity="0.9"/>
            <ellipse cx="40" cy="48" rx="25" ry="15" fill="#F7DC6F"/>
            <ellipse cx="35" cy="45" rx="8" ry="5" fill="#FDEBD0" opacity="0.6"/>
        </svg>`;
    }

    const decoyTypes = [
        { name: 'golfball', svg: createGolfBallSVG },
        { name: 'flag', svg: createGolfFlagSVG },
        { name: 'tee', svg: createGolfTeeSVG },
        { name: 'bunker', svg: createBunkerSVG }
    ];

    // ===========================================
    // UTILITY FUNCTIONS
    // ===========================================

    function randomRange(min, max) {
        return Math.floor(Math.random() * (max - min + 1)) + min;
    }

    function getRandomPosition() {
        const targetSize = 70;
        const padding = 15;
        const minDistance = 80;
        
        const maxX = arena.clientWidth - targetSize - padding;
        const maxY = arena.clientHeight - targetSize - padding;
        
        let attempts = 0;
        let pos;
        
        do {
            pos = {
                x: randomRange(padding, maxX),
                y: randomRange(padding, maxY)
            };
            attempts++;
            
            if (state.lastPosition && attempts < 10) {
                const dx = pos.x - state.lastPosition.x;
                const dy = pos.y - state.lastPosition.y;
                const distance = Math.sqrt(dx * dx + dy * dy);
                if (distance < minDistance) continue;
            }
            break;
        } while (attempts < 10);
        
        state.lastPosition = pos;
        return pos;
    }

    function getSpawnDelay() {
        const progress = state.catches / state.required;
        const speedUp = 1 - (progress * 0.4);
        const min = Math.floor(config.settings.min_spawn * speedUp);
        const max = Math.floor(config.settings.max_spawn * speedUp);
        return randomRange(Math.max(min, 200), Math.max(max, 400));
    }

    // ===========================================
    // GAME LOGIC
    // ===========================================

    function start() {
        state.catches = 0;
        state.timeLeft = state.timeLimit;
        state.active = true;
        state.targets = [];
        state.lastPosition = null;

        // Hide title during gameplay to save space
        $('cgTitle').classList.add('cg-hidden');
        $('cgSubtitle').classList.add('cg-hidden');

        $('cgStartBtn').classList.add('cg-hidden');
        $('cgRetryBtn').classList.add('cg-hidden');
        $('cgInstructions').classList.add('cg-hidden');
        $('cgResults').classList.add('cg-hidden');
        hud.classList.remove('cg-hidden');
        arena.classList.remove('cg-hidden');
        arena.innerHTML = '';

        updateProgress(0);
        updateTimer();
        startTimer();
        scheduleSpawn();
        
        haptic(HAPTIC.gameStart);
    }

    function startTimer() {
        state.timer = setInterval(() => {
            state.timeLeft--;
            updateTimer();
            if (state.timeLeft <= 0) {
                endGame(false);
            }
        }, 1000);
    }

    function updateTimer() {
        const el = $('cgTimer');
        el.textContent = state.timeLeft + 's';
        el.classList.toggle('warning', state.timeLeft <= 5);
    }

    function scheduleSpawn() {
        if (!state.active) return;
        
        const delay = getSpawnDelay();
        state.spawnTimer = setTimeout(() => {
            if (state.active) {
                spawnTarget();
                scheduleSpawn();
            }
        }, delay);
    }

    function spawnTarget() {
        if (!state.active) return;

        const isGurdy = Math.random() < 0.65;
        const pos = getRandomPosition();
        
        const target = document.createElement('div');
        target.className = 'cg-target spawning ' + (isGurdy ? 'gurdy' : 'decoy');
        target.style.left = pos.x + 'px';
        target.style.top = pos.y + 'px';
        
        if (isGurdy) {
            target.innerHTML = `<img src="${config.settings.gurdy_sprite}" alt="Gurdy" draggable="false">`;
            target.addEventListener('pointerdown', (e) => catchGurdy(e, target), { passive: false });
        } else {
            const decoy = decoyTypes[Math.floor(Math.random() * decoyTypes.length)];
            target.innerHTML = decoy.svg();
            target.addEventListener('pointerdown', (e) => tapDecoy(e, target), { passive: false });
        }
        
        arena.appendChild(target);
        state.targets.push(target);

        const progress = state.catches / state.required;
        const visibleTime = config.settings.gurdy_visible * (1 - progress * 0.25);

        const removeTimeout = setTimeout(() => {
            if (target.parentNode && !target.classList.contains('tapped')) {
                target.style.opacity = '0';
                target.style.transform = 'scale(0.5)';
                target.style.transition = 'all 0.2s ease-out';
                setTimeout(() => {
                    if (target.parentNode) target.remove();
                }, 200);
                state.targets = state.targets.filter(t => t !== target);
            }
        }, Math.max(visibleTime, 600));
        
        target.dataset.timeout = removeTimeout;
    }

    function updateProgress(catches) {
        const percent = Math.min((catches / state.required) * 100, 100);
        progressFill.style.width = percent + '%';
        progressText.textContent = catches + ' / ' + state.required;
        
        progressBar.classList.toggle('filled', percent > 50);
        
        if (catches > 0) {
            progressFill.classList.remove('pulse');
            void progressFill.offsetWidth;
            progressFill.classList.add('pulse');
        }
        
        if (catches >= state.required) {
            progressFill.classList.add('complete');
        }
    }

    function catchGurdy(e, target) {
        if (!state.active) return;
        if (!e.isTrusted) return;
        
        e.preventDefault();
        e.stopPropagation();
        
        if (target.classList.contains('tapped')) return;
        target.classList.add('tapped');
        
        if (target.dataset.timeout) {
            clearTimeout(parseInt(target.dataset.timeout));
        }
        
        state.catches++;
        updateProgress(state.catches);
        
        haptic(HAPTIC.catch);
        
        showCatchEffect(target);
        
        setTimeout(() => {
            if (target.parentNode) target.remove();
            state.targets = state.targets.filter(t => t !== target);
        }, 150);
        
        if (state.catches >= state.required) {
            endGame(true);
        }
    }

    function tapDecoy(e, target) {
        if (!state.active) return;
        if (!e.isTrusted) return;
        
        e.preventDefault();
        e.stopPropagation();
        
        if (target.classList.contains('tapped')) return;
        target.classList.add('tapped');
        
        if (target.dataset.timeout) {
            clearTimeout(parseInt(target.dataset.timeout));
        }
        
        showMissEffect(target);
        
        setTimeout(() => {
            if (target.parentNode) target.remove();
            state.targets = state.targets.filter(t => t !== target);
        }, 300);
    }

    function showCatchEffect(target) {
        const rect = target.getBoundingClientRect();
        const arenaRect = arena.getBoundingClientRect();
        
        const effect = document.createElement('div');
        effect.className = 'cg-catch-effect';
        effect.style.left = (rect.left - arenaRect.left + rect.width/2 - 45) + 'px';
        effect.style.top = (rect.top - arenaRect.top + rect.height/2 - 45) + 'px';
        effect.innerHTML = '<div class="burst"></div><div class="text">+1!</div>';
        
        arena.appendChild(effect);
        setTimeout(() => effect.remove(), 550);
    }

    function showMissEffect(target) {
        const rect = target.getBoundingClientRect();
        const arenaRect = arena.getBoundingClientRect();
        
        const effect = document.createElement('div');
        effect.className = 'cg-miss-effect';
        effect.style.left = (rect.left - arenaRect.left + rect.width/2 - 40) + 'px';
        effect.style.top = (rect.top - arenaRect.top + rect.height/2 - 40) + 'px';
        effect.innerHTML = '<div class="puff"></div><div class="nope-text">Nope!</div>';
        
        arena.appendChild(effect);
        setTimeout(() => effect.remove(), 450);
    }

    function endGame(won) {
        state.active = false;
        clearInterval(state.timer);
        clearTimeout(state.spawnTimer);
        
        state.targets.forEach(t => {
            if (t.dataset.timeout) clearTimeout(parseInt(t.dataset.timeout));
            t.remove();
        });
        state.targets = [];

        arena.classList.add('cg-hidden');
        hud.classList.add('cg-hidden');
        
        progressFill.classList.remove('pulse', 'complete');
        progressBar.classList.remove('filled');

        // Show title on results screen (subtitle stays hidden)
        $('cgTitle').classList.remove('cg-hidden');

        const results = $('cgResults');
        results.classList.remove('cg-hidden');

        $('cgScore').textContent = state.catches + '/' + state.required + ' catches';

        if (won) {
            results.className = 'cg-results success';
            $('cgResultIcon').textContent = '🏌️';
            $('cgMessage').textContent = config.meta.success_message;
            
            haptic(HAPTIC.win);
            
            markComplete();
        } else {
            results.className = 'cg-results warning';
            $('cgResultIcon').textContent = '😅';
            $('cgMessage').textContent = config.meta.failure_message;
            $('cgRetryBtn').classList.remove('cg-hidden');
        }
    }

    function retry() {
        $('cgResults').classList.add('cg-hidden');
        $('cgRetryBtn').classList.add('cg-hidden');

        // Show title and subtitle on start screen
        $('cgTitle').classList.remove('cg-hidden');
        $('cgSubtitle').classList.remove('cg-hidden');

        $('cgInstructions').classList.remove('cg-hidden');
        $('cgStartBtn').classList.remove('cg-hidden');
    }

    function markComplete() {
        // Skip AJAX in arcade mode
        if (arcade_mode) {
            console.log('[Gurdy Arcade] Game completed - not tracked in arcade mode');
            return;
        }
        
        if (typeof jQuery !== 'undefined' && typeof gurdy_ajax !== 'undefined') {
            jQuery.ajax({
                url: gurdy_ajax.ajax_url,
                method: 'POST',
                data: {
                    action: 'gurdy_complete_game',
                    nonce: gurdy_ajax.nonce,
                    game_type: 'catch_gurdy',
                    user_id: gurdy_ajax.user_id,
                    week: gurdy_ajax.current_week
                },
                success: function(r) {
                    if (r.success) {
                        console.log('[Gurdy] Completion recorded');
                        setTimeout(() => location.reload(), 3000);
                    }
                },
                error: function() {
                    console.error('[Gurdy] AJAX failed');
                }
            });
        } else {
            console.log('[Gurdy] Demo mode - no AJAX');
        }
    }

    // ===========================================
    // EVENT BINDINGS
    // ===========================================
    $('cgStartBtn').addEventListener('click', start);
    $('cgRetryBtn').addEventListener('click', retry);
    
    // Prevent context menu on long-press (mobile)
    arena.addEventListener('contextmenu', e => e.preventDefault());
})();
</script>