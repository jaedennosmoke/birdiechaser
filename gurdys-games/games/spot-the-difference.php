<?php
/**
 * Spot the Difference Game Template
 * 
 * Side-by-side image comparison game where players find differences between two images.
 * Desktop shows images side-by-side; mobile stacks vertically with scroll.
 * Wrong clicks incur time penalty + visual feedback. Find all differences to win.
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * Mobile Optimizations:
 * - touch-action: manipulation on image containers
 * - Minimum 44px touch targets via percentage-based hit tolerance
 * - Visual feedback on all interactions
 * - Haptic feedback on correct finds
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Spot the Difference",
 *     "short_description": "Find all 5 differences between these images!",
 *     "instructions": "Tap or click on differences between the two images...",
 *     "entry_criteria": "Find all differences to enter the pot.",
 *     "success_message": "Eagle eye! You found them all!",
 *     "failure_message": "Time's up! Keep looking next time."
 *   },
 *   "settings": {
 *     "time_limit": 60,
 *     "differences_required": 5,
 *     "wrong_click_penalty": 3,
 *     "hit_tolerance": 6
 *   },
 *   "images": {
 *     "image_a": "https://example.com/original.jpg",
 *     "image_b": "https://example.com/modified.jpg",
 *     "alt_text": "Golf course scene"
 *   },
 *   "differences": [
 *     {"id": 1, "x": 25.5, "y": 40.2, "radius": 5},
 *     {"id": 2, "x": 68.0, "y": 15.8, "radius": 4}
 *   ]
 * }
 * 
 * Coordinate System:
 * - x, y: Center point as percentage of image width/height (0-100)
 * - radius: Hit tolerance as percentage of image width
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
    isset( $game_data['settings'] ) &&
    isset( $game_data['images'] ) &&
    isset( $game_data['images']['image_a'] ) &&
    isset( $game_data['images']['image_b'] ) &&
    isset( $game_data['differences'] ) &&
    is_array( $game_data['differences'] ) &&
    count( $game_data['differences'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code>, <code>settings</code>, <code>images</code>, and <code>differences</code>.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta        = $game_data['meta'];
$settings    = $game_data['settings'];
$images      = $game_data['images'];
$differences = $game_data['differences'];

$time_limit          = isset( $settings['time_limit'] ) ? (int) $settings['time_limit'] : 60;
$differences_required = count( $differences );
$wrong_click_penalty = isset( $settings['wrong_click_penalty'] ) ? (int) $settings['wrong_click_penalty'] : 3;
$hit_tolerance       = isset( $settings['hit_tolerance'] ) ? (float) $settings['hit_tolerance'] : 6;

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'        => $meta,
    'settings'    => array(
        'time_limit'          => $time_limit,
        'differences_required' => $differences_required,
        'wrong_click_penalty' => $wrong_click_penalty,
        'hit_tolerance'       => $hit_tolerance,
    ),
    'images'      => $images,
    'differences' => $differences,
);
?>

<style>
    /* ===========================================
       SPOT THE DIFFERENCE - Mobile-First Styles
       Uses BirdieChaser design system tokens
       =========================================== */

    .std-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .std-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .std-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .std-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .std-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .std-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    /* ===========================================
       HUD BAR - Timer + Progress
       =========================================== */
    .std-hud {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
        padding: 10px 15px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
    }

    .std-timer {
        font-size: clamp(1.3rem, 4vw, 1.5rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        min-width: 55px;
        text-align: center;
        line-height: 1;
        flex-shrink: 0;
    }

    .std-timer.warning {
        color: #dc2626;
        animation: stdTimerPulse 0.6s ease-in-out infinite;
    }

    .std-progress-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }

    .std-progress-label {
        font-size: clamp(0.8rem, 2.5vw, 0.9rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        white-space: nowrap;
    }

    .std-progress-dots {
        display: flex;
        gap: 6px;
    }

    .std-dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: var(--color-cream-medium);
        border: 2px solid var(--color-brown-dark);
        transition: all 0.3s ease;
    }

    .std-dot.found {
        background: #16a34a;
        border-color: #15803d;
        animation: stdDotPop 0.4s ease;
    }

    /* ===========================================
       IMAGE COMPARISON AREA
       Mobile: Stacked, Desktop: Side-by-side
       =========================================== */
    .std-images-container {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-bottom: 20px;
    }

    .std-image-wrapper {
        position: relative;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        overflow: hidden;
        cursor: crosshair;
        /* CRITICAL: Prevents scroll interference on touch */
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        user-select: none;
        -webkit-user-select: none;
    }

    .std-image-label {
        position: absolute;
        top: 8px;
        left: 8px;
        background: var(--color-brown-dark);
        color: var(--color-cream-light);
        font-size: 0.7rem;
        font-weight: var(--font-weight-bold);
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 4px 10px;
        border-radius: 12px;
        z-index: 5;
        pointer-events: none;
    }

    .std-image {
        width: 100%;
        height: auto;
        display: block;
        /* Prevent image dragging */
        -webkit-user-drag: none;
        user-select: none;
        pointer-events: none;
    }

    /* Desktop: Side-by-side layout */
    @media (min-width: 768px) {
        .std-images-container {
            flex-direction: row;
            gap: 12px;
        }

        .std-image-wrapper {
            flex: 1;
        }
    }

    /* ===========================================
       CLICK FEEDBACK EFFECTS
       =========================================== */
    
    /* Correct find - green pulse ring */
    .std-found-marker {
        position: absolute;
        pointer-events: none;
        z-index: 20;
        transform: translate(-50%, -50%);
    }

    .std-found-marker .ring {
        width: 50px;
        height: 50px;
        border: 4px solid #16a34a;
        border-radius: 50%;
        background: rgba(22, 163, 74, 0.2);
        animation: stdFoundPulse 0.6s ease-out forwards;
    }

    .std-found-marker .check {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 1.4rem;
        color: #16a34a;
        animation: stdCheckPop 0.4s ease-out forwards;
    }

    /* Permanent marker after found */
    .std-permanent-marker {
        position: absolute;
        pointer-events: none;
        z-index: 15;
        transform: translate(-50%, -50%);
        width: 40px;
        height: 40px;
        border: 3px solid #16a34a;
        border-radius: 50%;
        background: rgba(22, 163, 74, 0.15);
    }

    .std-permanent-marker .check {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 1.1rem;
        color: #16a34a;
    }

    /* Wrong click - red ripple + shake */
    .std-wrong-marker {
        position: absolute;
        pointer-events: none;
        z-index: 20;
        transform: translate(-50%, -50%);
    }

    .std-wrong-marker .ripple {
        width: 40px;
        height: 40px;
        border: 3px solid #dc2626;
        border-radius: 50%;
        background: rgba(220, 38, 38, 0.2);
        animation: stdWrongRipple 0.5s ease-out forwards;
    }

    .std-wrong-marker .x-mark {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 1.2rem;
        color: #dc2626;
        font-weight: bold;
        animation: stdXPop 0.4s ease-out forwards;
    }

    /* Penalty indicator */
    .std-penalty-indicator {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(220, 38, 38, 0.9);
        color: white;
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: 1.5rem;
        padding: 12px 25px;
        border-radius: var(--radius-standard);
        z-index: 100;
        animation: stdPenaltyPop 0.8s ease-out forwards;
        pointer-events: none;
    }

    /* Image shake on wrong click */
    .std-image-wrapper.shaking {
        animation: stdShake 0.5s ease;
    }

    /* ===========================================
       RESULTS DISPLAY
       =========================================== */
    .std-results {
        padding: 28px 20px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .std-results.success {
        background: #f2daa0;
    }

    .std-results.warning {
        background: #f2daa0;
    }

    .std-result-icon {
        font-size: clamp(2.5rem, 10vw, 3.5rem);
        margin: 0 0 12px 0;
    }

    .std-score {
        font-size: clamp(1.5rem, 6vw, 2rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        font-family: var(--font-heading);
    }

    .std-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    /* ===========================================
       CONTROLS & BUTTONS
       =========================================== */
    .std-controls {
        text-align: center;
        margin-top: 20px;
    }

    .std-btn {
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
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    @media (hover: hover) {
        .std-btn:hover {
            opacity: 0.9;
        }
    }

    .std-btn:focus {
        outline: none;
    }

    .std-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .std-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    .std-hidden {
        display: none;
    }

    /* ===========================================
       ANIMATIONS
       =========================================== */
    @keyframes stdTimerPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.12); }
    }

    @keyframes stdDotPop {
        0% { transform: scale(1); }
        50% { transform: scale(1.4); }
        100% { transform: scale(1); }
    }

    @keyframes stdFoundPulse {
        0% { transform: scale(0.5); opacity: 1; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    @keyframes stdCheckPop {
        0% { transform: translate(-50%, -50%) scale(0); opacity: 0; }
        50% { transform: translate(-50%, -50%) scale(1.3); opacity: 1; }
        100% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
    }

    @keyframes stdWrongRipple {
        0% { transform: scale(0.8); opacity: 1; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    @keyframes stdXPop {
        0% { transform: translate(-50%, -50%) scale(0) rotate(-20deg); }
        50% { transform: translate(-50%, -50%) scale(1.2) rotate(10deg); }
        100% { transform: translate(-50%, -50%) scale(1) rotate(0deg); opacity: 0; }
    }

    @keyframes stdShake {
        0%, 100% { transform: translateX(0); }
        10% { transform: translateX(-6px); }
        20% { transform: translateX(6px); }
        30% { transform: translateX(-6px); }
        40% { transform: translateX(6px); }
        50% { transform: translateX(-4px); }
        60% { transform: translateX(4px); }
        70% { transform: translateX(-2px); }
        80% { transform: translateX(2px); }
    }

    @keyframes stdPenaltyPop {
        0% { transform: translate(-50%, -50%) scale(0.5); opacity: 0; }
        20% { transform: translate(-50%, -50%) scale(1.1); opacity: 1; }
        80% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
        100% { transform: translate(-50%, -70%) scale(0.8); opacity: 0; }
    }

    /* Reduced motion for accessibility */
    @media (prefers-reduced-motion: reduce) {
        .std-timer.warning,
        .std-dot.found,
        .std-found-marker .ring,
        .std-found-marker .check,
        .std-wrong-marker .ripple,
        .std-wrong-marker .x-mark,
        .std-image-wrapper.shaking,
        .std-penalty-indicator {
            animation: none;
        }
    }

    /* ===========================================
       TABLET+ RESPONSIVE
       =========================================== */
    @media (min-width: 640px) {
        .std-title { font-size: 1.4rem; margin-bottom: 8px; }
        .std-instructions { padding: 18px; }
        
        .std-hud {
            padding: 12px 18px;
            gap: 15px;
        }

        .std-dot {
            width: 16px;
            height: 16px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="std-title" id="stdTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="std-subtitle" id="stdSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="std-instructions" id="stdInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- HUD Bar (hidden until game starts) -->
<div class="std-hud std-hidden" id="stdHud">
    <div class="std-timer" id="stdTimer"><?php echo esc_html( $time_limit ); ?>s</div>
    <div class="std-progress-wrapper">
        <span class="std-progress-label">Found:</span>
        <div class="std-progress-dots" id="stdProgressDots">
            <?php for ( $i = 0; $i < $differences_required; $i++ ) : ?>
                <div class="std-dot" data-index="<?php echo $i; ?>"></div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- Image Comparison Area (hidden until game starts) -->
<div class="std-images-container std-hidden" id="stdImagesContainer">
    <div class="std-image-wrapper" id="stdImageWrapperA" data-image="a">
        <span class="std-image-label">Image A</span>
        <img src="<?php echo esc_url( $images['image_a'] ); ?>" 
             alt="<?php echo esc_attr( $images['alt_text'] ?? 'Image A' ); ?>" 
             class="std-image" 
             id="stdImageA"
             draggable="false">
    </div>
    <div class="std-image-wrapper" id="stdImageWrapperB" data-image="b">
        <span class="std-image-label">Image B</span>
        <img src="<?php echo esc_url( $images['image_b'] ); ?>" 
             alt="<?php echo esc_attr( $images['alt_text'] ?? 'Image B' ); ?>" 
             class="std-image" 
             id="stdImageB"
             draggable="false">
    </div>
</div>

<!-- Results (hidden until game ends) -->
<div id="stdResults" class="std-results std-hidden">
    <div class="std-result-icon" id="stdResultIcon"></div>
    <div class="std-score" id="stdScore"></div>
    <div class="std-message" id="stdMessage"></div>
</div>

<!-- Controls -->
<div class="std-controls">
    <button class="std-btn" id="stdStartBtn">Start Game</button>
    <button class="std-btn secondary std-hidden" id="stdRetryBtn">Try Again</button>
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
    let state = {
        active: false,
        timeLeft: config.settings.time_limit,
        timer: null,
        differences: [],      // Copy of config with .found property
        foundCount: 0,
        totalDifferences: config.settings.differences_required,
        wrongClicks: 0
    };

    // ===========================================
    // DOM HELPERS
    // ===========================================
    const $ = id => document.getElementById(id);
    const imageWrapperA = $('stdImageWrapperA');
    const imageWrapperB = $('stdImageWrapperB');

    // ===========================================
    // HAPTIC FEEDBACK
    // ===========================================
    function haptic(pattern) {
        if ('vibrate' in navigator) {
            try { navigator.vibrate(pattern); } catch (e) {}
        }
    }
    
    const HAPTIC = {
        found: [30, 20, 50],
        wrong: 100,
        win: [50, 30, 80, 30, 100]
    };

    // ===========================================
    // GAME INITIALIZATION
    // ===========================================
    
    function start() {
        // Reset state
        state.differences = config.differences.map(d => ({...d, found: false}));
        state.foundCount = 0;
        state.wrongClicks = 0;
        state.timeLeft = config.settings.time_limit;
        state.active = true;
        
        // Hide title during gameplay to save space
        $('stdTitle').classList.add('std-hidden');
        $('stdSubtitle').classList.add('std-hidden');
        
        // Update UI
        $('stdStartBtn').classList.add('std-hidden');
        $('stdRetryBtn').classList.add('std-hidden');
        $('stdInstructions').classList.add('std-hidden');
        $('stdResults').classList.add('std-hidden');
        $('stdHud').classList.remove('std-hidden');
        $('stdImagesContainer').classList.remove('std-hidden');
        
        // Reset progress dots
        document.querySelectorAll('.std-dot').forEach(dot => {
            dot.classList.remove('found');
        });
        
        // Clear any existing markers
        clearAllMarkers();
        
        // Start timer
        updateTimer();
        state.timer = setInterval(() => {
            state.timeLeft--;
            updateTimer();
            if (state.timeLeft <= 0) {
                endGame(false);
            }
        }, 1000);
        
        // Attach click handlers
        initClickHandlers();
    }
    
    function initClickHandlers() {
        // Both images are clickable
        imageWrapperA.addEventListener('click', handleImageClick);
        imageWrapperB.addEventListener('click', handleImageClick);
        
        // Touch support
        imageWrapperA.addEventListener('touchend', handleTouchEnd);
        imageWrapperB.addEventListener('touchend', handleTouchEnd);
    }
    
    function removeClickHandlers() {
        imageWrapperA.removeEventListener('click', handleImageClick);
        imageWrapperB.removeEventListener('click', handleImageClick);
        imageWrapperA.removeEventListener('touchend', handleTouchEnd);
        imageWrapperB.removeEventListener('touchend', handleTouchEnd);
    }
    
    function clearAllMarkers() {
        document.querySelectorAll('.std-permanent-marker, .std-found-marker, .std-wrong-marker').forEach(el => el.remove());
    }

    // ===========================================
    // TIMER
    // ===========================================
    
    function updateTimer() {
        const el = $('stdTimer');
        el.textContent = state.timeLeft + 's';
        el.classList.toggle('warning', state.timeLeft <= 10);
    }

    // ===========================================
    // CLICK HANDLING
    // ===========================================
    
    function handleTouchEnd(e) {
        // Prevent default to avoid double-firing with click
        e.preventDefault();
        
        if (!state.active) return;
        if (e.touches && e.touches.length > 0) return; // Multi-touch
        
        // Get touch position from changedTouches
        const touch = e.changedTouches[0];
        const wrapper = e.currentTarget;
        const img = wrapper.querySelector('.std-image');
        const rect = img.getBoundingClientRect();
        
        // Calculate percentage position
        const x = ((touch.clientX - rect.left) / rect.width) * 100;
        const y = ((touch.clientY - rect.top) / rect.height) * 100;
        
        // Get pixel position for effects
        const pixelX = touch.clientX - rect.left;
        const pixelY = touch.clientY - rect.top;
        
        processClick(wrapper, x, y, pixelX, pixelY);
    }
    
    function handleImageClick(e) {
        if (!state.active) return;
        
        const wrapper = e.currentTarget;
        const img = wrapper.querySelector('.std-image');
        const rect = img.getBoundingClientRect();
        
        // Calculate percentage position relative to image
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;
        
        // Get pixel position for effect placement
        const pixelX = e.clientX - rect.left;
        const pixelY = e.clientY - rect.top;
        
        processClick(wrapper, x, y, pixelX, pixelY);
    }
    
    function processClick(wrapper, x, y, pixelX, pixelY) {
        // Check against each unfound difference
        for (const diff of state.differences) {
            if (diff.found) continue;
            
            // Calculate distance from click to difference center
            const distance = Math.sqrt(
                Math.pow(x - diff.x, 2) + 
                Math.pow(y - diff.y, 2)
            );
            
            // Hit detection with tolerance
            const hitRadius = (diff.radius || 5) + config.settings.hit_tolerance;
            
            if (distance <= hitRadius) {
                markDifferenceFound(diff, pixelX, pixelY);
                return;
            }
        }
        
        // No hit - wrong click
        handleWrongClick(wrapper, pixelX, pixelY);
    }

    // ===========================================
    // CORRECT FIND
    // ===========================================
    
    function markDifferenceFound(diff, pixelX, pixelY) {
        diff.found = true;
        state.foundCount++;
        
        haptic(HAPTIC.found);
        
        // Show effect on BOTH images at the same position
        showFoundEffect(imageWrapperA, diff.x, diff.y);
        showFoundEffect(imageWrapperB, diff.x, diff.y);
        
        // Add permanent markers
        addPermanentMarker(imageWrapperA, diff.x, diff.y);
        addPermanentMarker(imageWrapperB, diff.x, diff.y);
        
        // Update progress dots
        const dots = document.querySelectorAll('.std-dot');
        if (dots[state.foundCount - 1]) {
            dots[state.foundCount - 1].classList.add('found');
        }
        
        // Check win condition
        if (state.foundCount >= state.totalDifferences) {
            setTimeout(() => endGame(true), 500);
        }
    }
    
    function showFoundEffect(wrapper, percentX, percentY) {
        const effect = document.createElement('div');
        effect.className = 'std-found-marker';
        effect.style.left = percentX + '%';
        effect.style.top = percentY + '%';
        effect.innerHTML = '<div class="ring"></div><span class="check">✓</span>';
        
        wrapper.appendChild(effect);
        setTimeout(() => effect.remove(), 600);
    }
    
    function addPermanentMarker(wrapper, percentX, percentY) {
        const marker = document.createElement('div');
        marker.className = 'std-permanent-marker';
        marker.style.left = percentX + '%';
        marker.style.top = percentY + '%';
        marker.innerHTML = '<span class="check">✓</span>';
        
        wrapper.appendChild(marker);
    }

    // ===========================================
    // WRONG CLICK
    // ===========================================
    
    function handleWrongClick(wrapper, pixelX, pixelY) {
        state.wrongClicks++;
        
        haptic(HAPTIC.wrong);
        
        // Apply time penalty
        state.timeLeft = Math.max(0, state.timeLeft - config.settings.wrong_click_penalty);
        updateTimer();
        
        // Show wrong click effect
        showWrongEffect(wrapper, pixelX, pixelY);
        
        // Shake the image wrapper
        wrapper.classList.add('shaking');
        setTimeout(() => wrapper.classList.remove('shaking'), 500);
        
        // Show penalty indicator
        showPenaltyIndicator();
        
        // Check if time ran out from penalty
        if (state.timeLeft <= 0) {
            endGame(false);
        }
    }
    
    function showWrongEffect(wrapper, pixelX, pixelY) {
        const effect = document.createElement('div');
        effect.className = 'std-wrong-marker';
        effect.style.left = pixelX + 'px';
        effect.style.top = pixelY + 'px';
        effect.innerHTML = '<div class="ripple"></div><span class="x-mark">✕</span>';
        
        wrapper.appendChild(effect);
        setTimeout(() => effect.remove(), 500);
    }
    
    function showPenaltyIndicator() {
        const indicator = document.createElement('div');
        indicator.className = 'std-penalty-indicator';
        indicator.textContent = '-' + config.settings.wrong_click_penalty + 's';
        
        document.body.appendChild(indicator);
        setTimeout(() => indicator.remove(), 800);
    }

    // ===========================================
    // GAME END
    // ===========================================
    
    function endGame(won) {
        state.active = false;
        clearInterval(state.timer);
        removeClickHandlers();
        
        // Hide game area
        $('stdHud').classList.add('std-hidden');
        $('stdImagesContainer').classList.add('std-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('stdTitle').classList.remove('std-hidden');
        
        // Show results
        const results = $('stdResults');
        results.classList.remove('std-hidden');
        
        $('stdScore').textContent = state.foundCount + '/' + state.totalDifferences + ' Found';
        
        if (won) {
            results.className = 'std-results success';
            $('stdResultIcon').textContent = '🔍';
            $('stdMessage').textContent = config.meta.success_message;
            haptic(HAPTIC.win);
            markComplete();
        } else {
            results.className = 'std-results warning';
            $('stdResultIcon').textContent = '⏰';
            $('stdMessage').textContent = config.meta.failure_message;
            $('stdRetryBtn').classList.remove('std-hidden');
        }
    }
    
    // ===========================================
    // COMPLETION HANDLER
    // ===========================================
    
    function markComplete() {
        // Arcade mode: Show play again, skip server call
        if (arcade_mode) {
            console.log('[Spot the Difference] Arcade mode — skipping completion tracking');
            $('stdRetryBtn').textContent = 'Play Again';
            $('stdRetryBtn').classList.remove('std-hidden');
            return;
        }
        
        // Verify AJAX object exists
        if (typeof gurdy_ajax === 'undefined') {
            console.error('[Spot the Difference] gurdy_ajax not defined');
            return;
        }
        
        // Send completion to server
        fetch(gurdy_ajax.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'gurdy_complete_game',
                nonce: gurdy_ajax.nonce,
                game_type: 'spot_the_difference',
                user_id: gurdy_ajax.user_id,
                week: gurdy_ajax.current_week
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('[Spot the Difference] Completion response:', data);
        })
        .catch(error => {
            console.error('[Spot the Difference] Completion error:', error);
        });
    }

    // ===========================================
    // EVENT BINDINGS
    // ===========================================
    
    $('stdStartBtn').addEventListener('click', start);
    $('stdRetryBtn').addEventListener('click', start);
    
})();
</script>