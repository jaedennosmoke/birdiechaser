<?php
/**
 * Puzzle Drop Game Template
 * 
 * Unified drag-and-drop puzzle game supporting two formats:
 * - Labels Format: Drag emoji/text pieces into matching slots (golf terms, club names, etc.)
 * - Grid Format: Drag image pieces to reassemble a picture (uses CSS background-position slicing)
 * 
 * Uses Pointer Events API for cross-device compatibility (desktop + mobile + tablet).
 * Built on patterns from javascript.info and setPointerCapture best practices.
 * 
 * Mobile Optimizations:
 * - touch-action: none on draggables eliminates 300ms tap delay
 * - Document-level event listeners for reliable drag tracking
 * - Minimum 54px touch targets (Apple recommends 44px)
 * - Haptic feedback on successful drops
 * - Visual feedback throughout drag lifecycle
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Puzzle Drop",
 *     "short_description": "Drag each piece to its correct spot!",
 *     "instructions": "Drag pieces from the bank to their matching slots...",
 *     "entry_criteria": "Complete all puzzles to enter the pot.",
 *     "success_message": "Perfect! You've entered the Gurdy's Games Pot!",
 *     "failure_message": "Not quite! Give it another shot."
 *   },
 *   "settings": {
 *     "puzzles_required": 3,
 *     "total_puzzles": 3
 *   },
 *   "puzzles": [
 *     {
 *       "format": "labels",
 *       "title": "Match the Clubs",
 *       "pieces": [
 *         {"id": "a", "content": "Driver", "icon": "🏌️"},
 *         {"id": "b", "content": "Putter", "icon": "⛳"}
 *       ],
 *       "slots": [
 *         {"accepts": "a", "hint": "Tee shot club"},
 *         {"accepts": "b", "hint": "Green club"}
 *       ]
 *     },
 *     {
 *       "format": "grid",
 *       "title": "Reassemble the Hole",
 *       "image": "https://example.com/hole-18.jpg",
 *       "grid": 3
 *     }
 *   ]
 * }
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
    isset( $game_data['puzzles'] ) &&
    is_array( $game_data['puzzles'] ) &&
    count( $game_data['puzzles'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code>, <code>settings</code>, and <code>rounds</code> arrays.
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
$puzzles  = $game_data['puzzles'];

$total_puzzles    = count( $puzzles );
$puzzles_required = isset( $settings['puzzles_required'] ) ? (int) $settings['puzzles_required'] : $total_puzzles;

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'             => $meta,
    'settings'         => array(
        'total_puzzles'    => $total_puzzles,
        'puzzles_required' => $puzzles_required,
    ),
    'puzzles'          => $puzzles,
);
?>

<style>
    /* ===========================================
       PUZZLE DROP - Mobile-First Game Styles
       Uses BirdieChaser design system tokens
       =========================================== */

    .pd-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1rem, 3vw, 1.25rem);
        color: var(--color-brown-dark);
        margin: 0 0 4px 0;
        text-align: center;
        line-height: 1.2;
    }

    .pd-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 10px 0;
        font-size: clamp(0.8rem, 2vw, 0.9rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .pd-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 10px 12px;
        margin-bottom: 12px;
    }

    .pd-instructions h3 {
        font-family: var(--font-heading);
        font-size: 0.9rem;
        color: var(--color-brown-dark);
        margin: 0 0 5px 0;
    }

    .pd-instructions p {
        font-size: 0.82rem;
        color: var(--color-brown-dark);
        margin: 0 0 5px 0;
        line-height: 1.4;
    }

    .pd-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 8px 0 0 0;
        padding-top: 8px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    /* ===========================================
       HUD BAR - Progress tracking
       =========================================== */
    .pd-hud {
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding: 8px 12px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
    }

    .pd-puzzle-counter {
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
    }

    .pd-progress-dots {
        display: flex;
        gap: 6px;
    }

    .pd-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--color-cream-medium);
        border: 2px solid var(--color-brown-dark);
        transition: all 0.3s ease;
    }

    .pd-dot.complete {
        background: #16a34a;
        border-color: #15803d;
    }

    .pd-dot.current {
        background: var(--color-yellow-bright);
        border-color: var(--color-brown-dark);
        transform: scale(1.2);
    }

    /* ===========================================
       PUZZLE TITLE (per-puzzle)
       =========================================== */
    .pd-puzzle-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        color: var(--color-brown-dark);
        text-align: center;
        margin: 0 0 10px 0;
        padding-bottom: 6px;
        border-bottom: var(--stroke-thin) solid var(--color-cream-medium);
    }

    /* ===========================================
       GAME LAYOUT - Grid left, pieces right
       =========================================== */
    .pd-game-layout {
        display: flex;
        flex-direction: row;
        gap: 20px;
        align-items: stretch;
        justify-content: center;
        width: 100%;
    }
    
    .pd-game-layout .pd-drop-zone {
        flex-shrink: 0;
    }
    
    /* Stack vertically on mobile */
    @media (max-width: 639px) {
        .pd-game-layout {
            flex-direction: column;
            align-items: center;
        }
        
        .pd-bank-pieces {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    /* ===========================================
       DROP ZONE - Where slots live
       =========================================== */
    .pd-drop-zone {
        background: var(--color-cream-medium);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 10px;
        margin-bottom: 10px;
        box-sizing: border-box;
    }

    /* Labels format: flexible row/wrap layout */
    .pd-drop-zone.labels-format {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: center;
        align-items: flex-start;
        min-height: 80px;
    }

    /* Grid format: CSS grid layout - explicit size */
    .pd-drop-zone.grid-format {
        display: grid;
        gap: 4px;
        padding: 4px;
        position: relative;
        transition: gap 0.5s ease, padding 0.5s ease;
        width: 100%;
        max-width: 400px;
        min-height: 400px;
        margin: 0 auto 10px;
    }
    
    /* Completed state - seamless image reveal */
    .pd-drop-zone.grid-format.completed {
        gap: 0;
        padding: 0;
        overflow: hidden;
        border-radius: var(--radius-standard);
    }
    
    .pd-drop-zone.grid-format.completed .pd-slot {
        border: none !important;
        border-radius: 0;
        background: transparent !important;
    }
    
    .pd-drop-zone.grid-format.completed .pd-slot.correct {
        background: transparent !important;
    }
    
    .pd-drop-zone.grid-format.completed .pd-piece.grid-piece {
        border: none !important;
        border-radius: 0;
        box-shadow: none !important;
        transform: none !important;
        cursor: default;
        pointer-events: none;
        transition: border 0.3s ease, border-radius 0.3s ease, box-shadow 0.3s ease;
    }

    /* ===========================================
       SLOTS - Drop targets
       =========================================== */
    .pd-slot {
        background: rgba(255, 255, 255, 0.6);
        border: 3px dashed var(--color-brown-dark);
        border-radius: var(--radius-small);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
        box-sizing: border-box;
    }

    /* Labels slot sizing - compressed for 3:2 ratio */
    .pd-drop-zone.labels-format .pd-slot {
        min-width: 100px;
        min-height: 70px;
        padding: 8px;
        flex: 1 1 calc(50% - 10px);
        max-width: calc(50% - 5px);
    }

    /* Grid slot sizing (square, determined by grid) */
    .pd-drop-zone.grid-format .pd-slot {
        border-width: 2px;
        border-radius: 4px;
        aspect-ratio: 1 / 1;
        min-width: 80px;
        min-height: 80px;
    }

    .pd-slot-hint {
        font-size: clamp(0.7rem, 2vw, 0.8rem);
        color: var(--color-text-muted);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .pd-slot.hover-active {
        background: rgba(255, 215, 0, 0.3);
        border-color: var(--color-yellow-bright);
        border-style: solid;
        transform: scale(1.02);
    }

    .pd-slot.filled {
        border-style: solid;
        border-color: var(--color-brown-dark);
        background: var(--color-cream-light);
    }

    .pd-slot.correct {
        background: rgba(22, 163, 74, 0.2);
        border-color: #16a34a;
    }

    .pd-slot.incorrect {
        background: rgba(220, 38, 38, 0.2);
        border-color: #dc2626;
        animation: pdShake 0.5s ease;
    }

    /* ===========================================
       PIECE BANK - Where pieces start (right side, vertical)
       =========================================== */
    .pd-bank {
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 10px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
    }

    .pd-bank-label {
        font-size: 0.75rem;
        color: var(--color-text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin: 0 0 6px 0;
        font-weight: var(--font-weight-bold);
    }

    .pd-bank-pieces {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 6px;
        justify-content: center;
        align-content: center;
        flex: 1;
    }

    /* ===========================================
       PIECES - Draggable elements
       CRITICAL: touch-action: none for mobile
       =========================================== */
    .pd-piece {
        background: var(--color-brown-dark);
        color: var(--color-cream-light);
        border: 3px solid var(--color-brown-darker, #3d2314);
        border-radius: var(--radius-small);
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        /* CRITICAL: Eliminates 300ms tap delay on mobile */
        touch-action: none;
        -webkit-tap-highlight-color: transparent;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        position: relative;
        z-index: 10;
        box-sizing: border-box;
    }

    /* Labels piece styling - compressed for 3:2 ratio */
    .pd-piece.labels-piece {
        padding: 8px 12px;
        min-width: 80px;
        width: auto;
        max-width: 140px;
        /* Prevent flex stretching when in slot */
        flex: 0 0 auto;
        align-self: center;
    }

    /* CRITICAL: Maintain piece dimensions when placed in slot */
    .pd-slot .pd-piece.labels-piece {
        /* Override any slot flex influence */
        width: auto !important;
        min-width: 80px !important;
        max-width: 140px !important;
        flex: 0 0 auto !important;
    }

    .pd-piece-icon {
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        display: block;
        margin-bottom: 2px;
        line-height: 1;
    }

    .pd-piece-text {
        font-size: clamp(0.75rem, 2vw, 0.85rem);
        font-weight: var(--font-weight-bold);
        white-space: nowrap;
    }

    /* Grid piece styling (image slice) - smaller for bank */
    .pd-piece.grid-piece {
        background-repeat: no-repeat;
        flex-shrink: 0;
        width: 60px;
        height: 60px;
    }
    
    /* Grid pieces when placed fill the slot */
    .pd-slot .pd-piece.grid-piece {
        width: 100% !important;
        height: 100% !important;
    }

    /* Dragging state - applied via JS */
    .pd-piece.dragging {
        cursor: grabbing;
        z-index: 1000;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        transform: scale(1.05) rotate(2deg);
        opacity: 0.95;
    }

    /* Piece placed in slot - still draggable for swapping */
    .pd-piece.placed {
        cursor: grab;
        transform: none;
        /* Ensure dimensions don't change */
        width: auto !important;
        height: auto !important;
    }

    /* Snap-back animation */
    .pd-piece.snap-back {
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), 
                    left 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), 
                    top 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    /* Hover only on non-touch devices */
    @media (hover: hover) {
        .pd-piece:hover:not(.dragging) {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
    }

    /* ===========================================
       CONTROLS & BUTTONS
       =========================================== */
    .pd-controls {
        text-align: center;
        margin-top: 12px;
    }

    .pd-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-bold);
        font-size: 0.85rem;
        text-transform: uppercase;
        color: var(--color-cream-light);
        background: var(--color-brown-dark);
        border: none;
        border-radius: var(--radius-standard);
        padding: 10px 28px;
        cursor: pointer;
        margin: 4px;
        transition: opacity 0.2s ease, transform 0.1s ease;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    @media (hover: hover) {
        .pd-btn:hover {
            opacity: 0.9;
        }
    }

    .pd-btn:focus {
        outline: none;
    }

    .pd-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .pd-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    /* ===========================================
       RESULTS DISPLAY
       =========================================== */
    .pd-results {
        padding: 20px 15px;
        background: #f2daa0;
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 12px;
    }

    .pd-results.success {
        background: #f2daa0;
    }

    .pd-results.warning {
        background: #f2daa0;
    }

    .pd-result-icon {
        font-size: clamp(2rem, 8vw, 2.5rem);
        margin: 0 0 8px 0;
    }

    .pd-score {
        font-size: clamp(1.2rem, 5vw, 1.5rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        font-family: var(--font-heading);
    }

    .pd-message {
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.4;
        margin: 0;
    }

    .pd-hidden {
        display: none;
    }

    /* ===========================================
       SUCCESS EFFECT - Checkmark burst
       =========================================== */
    .pd-success-effect {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100px;
        height: 100px;
        pointer-events: none;
        z-index: 2000;
    }

    .pd-success-effect .burst {
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: radial-gradient(circle, 
            rgba(22, 163, 74, 0.8) 0%, 
            rgba(22, 163, 74, 0.4) 40%,
            transparent 70%
        );
        animation: pdBurst 0.6s ease-out forwards;
    }

    .pd-success-effect .check {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 2.5rem;
        color: #ffffff;
        background: #16a34a;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 20px rgba(22, 163, 74, 0.5);
        animation: pdCheckPop 0.6s ease-out forwards;
    }

    /* ===========================================
       ANIMATIONS
       =========================================== */
    @keyframes pdShake {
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

    @keyframes pdBurst {
        0% { transform: scale(0.3); opacity: 1; }
        100% { transform: scale(2); opacity: 0; }
    }

    @keyframes pdCheckPop {
        0% { transform: translate(-50%, -50%) scale(0); opacity: 0; }
        50% { transform: translate(-50%, -50%) scale(1.3); opacity: 1; }
        100% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
    }

    @keyframes pdPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.4); }
        50% { box-shadow: 0 0 0 8px rgba(22, 163, 74, 0); }
    }

    /* Reduced motion for accessibility */
    @media (prefers-reduced-motion: reduce) {
        .pd-piece,
        .pd-slot,
        .pd-dot,
        .pd-slot.incorrect,
        .pd-success-effect .burst,
        .pd-success-effect .check {
            animation: none;
            transition: none;
        }
    }

    /* ===========================================
       TABLET+ RESPONSIVE
       =========================================== */
    @media (min-width: 640px) {
        .pd-title { font-size: 1.2rem; }
        
        .pd-drop-zone.labels-format .pd-slot {
            min-width: 110px;
            min-height: 80px;
            flex: 0 1 calc(33.333% - 10px);
            max-width: calc(33.333% - 7px);
        }
        
        .pd-piece.labels-piece {
            padding: 10px 14px;
            min-width: 90px;
            max-width: 150px;
        }
        
        .pd-drop-zone.grid-format {
            max-width: 450px;
            min-height: 450px;
        }
        
        .pd-piece.grid-piece {
            width: 70px;
            height: 70px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="pd-title" id="pdTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="pd-subtitle" id="pdSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="pd-instructions" id="pdInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- HUD Bar (hidden until game starts) -->
<div class="pd-hud pd-hidden" id="pdHud">
    <div class="pd-puzzle-counter">
        Puzzle <span id="pdCurrentPuzzle">1</span> of <?php echo esc_html( $total_puzzles ); ?>
    </div>
    <div class="pd-progress-dots" id="pdProgressDots">
        <?php for ( $i = 0; $i < $total_puzzles; $i++ ) : ?>
            <div class="pd-dot" data-index="<?php echo $i; ?>"></div>
        <?php endfor; ?>
    </div>
</div>

<!-- Puzzle Area (hidden until game starts) -->
<div id="pdPuzzleArea" class="pd-hidden">
    <h3 class="pd-puzzle-title" id="pdPuzzleTitle"></h3>
    <div class="pd-game-layout" id="pdGameLayout">
        <div class="pd-drop-zone" id="pdDropZone"></div>
        <div class="pd-bank">
            <div class="pd-bank-label">Drag pieces:</div>
            <div class="pd-bank-pieces" id="pdBankPieces"></div>
        </div>
    </div>
</div>

<!-- Results (hidden until game ends) -->
<div id="pdResults" class="pd-results pd-hidden">
    <div class="pd-result-icon" id="pdResultIcon"></div>
    <div class="pd-score" id="pdScore"></div>
    <div class="pd-message" id="pdMessage"></div>
</div>

<!-- Controls -->
<div class="pd-controls">
    <button class="pd-btn" id="pdStartBtn">Start Puzzling!</button>
    <button class="pd-btn secondary pd-hidden" id="pdNextBtn">Next Puzzle</button>
    <button class="pd-btn secondary pd-hidden" id="pdRetryBtn">Try Again</button>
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
        puzzleIndex: 0,
        puzzlesCompleted: 0,
        totalPuzzles: config.settings.total_puzzles,
        currentPuzzle: null,
        pieces: [],
        slots: [],
        active: false,
        validating: false,
        dragState: null
    };

    // ===========================================
    // DOM REFERENCES
    // ===========================================
    
    const $ = id => document.getElementById(id);
    const dropZone = $('pdDropZone');
    const bankPieces = $('pdBankPieces');

    // ===========================================
    // HAPTIC FEEDBACK
    // ===========================================
    
    const HAPTIC = {
        pickup: 10,
        drop: 20,
        correct: [30, 20, 30],
        complete: [50, 30, 50]
    };

    function haptic(pattern) {
        if (navigator.vibrate) {
            navigator.vibrate(pattern);
        }
    }

    // ===========================================
    // UTILITY FUNCTIONS
    // ===========================================

    function shuffleArray(array) {
        const arr = [...array];
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        return arr;
    }

    function rectsOverlap(rect1, rect2, threshold = 0.3) {
        const overlapX = Math.max(0, Math.min(rect1.right, rect2.right) - Math.max(rect1.left, rect2.left));
        const overlapY = Math.max(0, Math.min(rect1.bottom, rect2.bottom) - Math.max(rect1.top, rect2.top));
        const overlapArea = overlapX * overlapY;
        const rect1Area = rect1.width * rect1.height;
        return overlapArea / rect1Area >= threshold;
    }

    // ===========================================
    // GAME INITIALIZATION
    // ===========================================

    function start() {
        state.puzzleIndex = 0;
        state.puzzlesCompleted = 0;
        state.active = true;
        state.validating = false;
        
        // Hide title during gameplay to save space
        $('pdTitle').classList.add('pd-hidden');
        $('pdSubtitle').classList.add('pd-hidden');
        $('pdPuzzleTitle').classList.add('pd-hidden');
        
        $('pdStartBtn').classList.add('pd-hidden');
        $('pdRetryBtn').classList.add('pd-hidden');
        $('pdInstructions').classList.add('pd-hidden');
        $('pdResults').classList.add('pd-hidden');
        $('pdHud').classList.remove('pd-hidden');
        $('pdPuzzleArea').classList.remove('pd-hidden');
        $('pdNextBtn').classList.add('pd-hidden');
        
        // Reset progress dots
        document.querySelectorAll('.pd-dot').forEach((dot, i) => {
            dot.classList.remove('complete', 'current');
            if (i === 0) dot.classList.add('current');
        });
        
        loadPuzzle();
    }

    // ===========================================
    // PUZZLE LOADING
    // ===========================================
    
    function loadPuzzle() {
        state.currentPuzzle = config.puzzles[state.puzzleIndex];
        state.pieces = [];
        state.slots = [];
        state.validating = false;
        
        // Update HUD
        $('pdCurrentPuzzle').textContent = state.puzzleIndex + 1;
        $('pdPuzzleTitle').textContent = state.currentPuzzle.title || `Puzzle ${state.puzzleIndex + 1}`;
        
        // Update progress dots
        document.querySelectorAll('.pd-dot').forEach((dot, i) => {
            dot.classList.remove('current');
            if (i === state.puzzleIndex) dot.classList.add('current');
        });
        
        // Clear previous content
        dropZone.innerHTML = '';
        dropZone.classList.remove('completed');
        bankPieces.innerHTML = '';
        
        // Reset drop zone inline styles
        dropZone.style.width = '';
        dropZone.style.height = '';
        dropZone.style.gridTemplateColumns = '';
        
        // Load based on format
        if (state.currentPuzzle.format === 'grid') {
            loadGridPuzzle();
        } else {
            loadLabelsPuzzle();
        }
    }
    
    function loadLabelsPuzzle() {
        dropZone.className = 'pd-drop-zone labels-format';
        
        // Create slots
        state.currentPuzzle.slots.forEach((slot, i) => {
            const slotEl = document.createElement('div');
            slotEl.className = 'pd-slot';
            slotEl.dataset.index = i;
            slotEl.dataset.accepts = slot.accepts;
            slotEl.dataset.hint = slot.hint || '';
            slotEl.innerHTML = `<span class="pd-slot-hint">${slot.hint || ''}</span>`;
            dropZone.appendChild(slotEl);
            
            state.slots.push({
                el: slotEl,
                accepts: slot.accepts,
                filled: false,
                pieceId: null
            });
        });
        
        // Shuffle and create pieces
        const shuffledPieces = shuffleArray(state.currentPuzzle.pieces);
        shuffledPieces.forEach((piece) => {
            const pieceEl = document.createElement('div');
            pieceEl.className = 'pd-piece labels-piece';
            pieceEl.dataset.id = piece.id;
            pieceEl.innerHTML = `
                <span class="pd-piece-icon">${piece.icon || ''}</span>
                <span class="pd-piece-text">${piece.content}</span>
            `;
            bankPieces.appendChild(pieceEl);
            
            state.pieces.push({
                id: piece.id,
                el: pieceEl,
                placed: false,
                slotIndex: null,
                isGrid: false
            });
        });
        
        // Setup drag handlers
        setupDragHandlers();
    }
    
    function loadGridPuzzle() {
        const gridSize = state.currentPuzzle.grid || 3;
        const imageUrl = state.currentPuzzle.image;
        
        dropZone.className = 'pd-drop-zone grid-format';
        dropZone.style.gridTemplateColumns = `repeat(${gridSize}, 1fr)`;
        
        // Create slots and pieces
        const totalPieces = gridSize * gridSize;
        const pieceIds = [];
        
        for (let i = 0; i < totalPieces; i++) {
            const pieceId = `grid_${i}`;
            pieceIds.push(pieceId);
            
            // Create slot
            const slotEl = document.createElement('div');
            slotEl.className = 'pd-slot';
            slotEl.dataset.index = i;
            slotEl.dataset.accepts = pieceId;
            dropZone.appendChild(slotEl);
            
            state.slots.push({
                el: slotEl,
                accepts: pieceId,
                filled: false,
                pieceId: null
            });
        }
        
        // Bank piece size
        const bankPieceSize = 60;
        
        // Create shuffled pieces
        const shuffledIds = shuffleArray(pieceIds);
        shuffledIds.forEach((pieceId) => {
            const index = parseInt(pieceId.split('_')[1]);
            const row = Math.floor(index / gridSize);
            const col = index % gridSize;
            
            const pieceEl = document.createElement('div');
            pieceEl.className = 'pd-piece grid-piece';
            pieceEl.dataset.id = pieceId;
            pieceEl.dataset.gridSize = gridSize;
            pieceEl.dataset.row = row;
            pieceEl.dataset.col = col;
            pieceEl.style.backgroundImage = `url(${imageUrl})`;
            pieceEl.style.backgroundSize = `${gridSize * 100}% ${gridSize * 100}%`;
            
            // Calculate background position for this slice
            const posX = gridSize > 1 ? (col / (gridSize - 1)) * 100 : 0;
            const posY = gridSize > 1 ? (row / (gridSize - 1)) * 100 : 0;
            pieceEl.style.backgroundPosition = `${posX}% ${posY}%`;
            
            bankPieces.appendChild(pieceEl);
            
            state.pieces.push({
                id: pieceId,
                el: pieceEl,
                placed: false,
                slotIndex: null,
                isGrid: true,
                bankSize: bankPieceSize
            });
        });
        
        // Setup drag handlers
        setupDragHandlers();
    }

    // ===========================================
    // DRAG AND DROP SYSTEM
    // ===========================================
    
    function setupDragHandlers() {
        state.pieces.forEach((pieceState) => {
            const piece = pieceState.el;
            
            piece.addEventListener('pointerdown', (e) => {
                if (!state.active || state.validating) return;
                
                e.preventDefault();
                
                // Get original position info BEFORE modifying
                const rect = piece.getBoundingClientRect();
                const shiftX = e.clientX - rect.left;
                const shiftY = e.clientY - rect.top;
                const originalParent = piece.parentElement;
                const originalWidth = piece.offsetWidth;
                const originalHeight = piece.offsetHeight;
                
                // Check if piece is in a slot (for swap tracking)
                let sourceSlot = null;
                if (originalParent.classList.contains('pd-slot')) {
                    const slotIndex = parseInt(originalParent.dataset.index);
                    sourceSlot = state.slots[slotIndex];
                }
                
                // Move to body for absolute positioning
                document.body.appendChild(piece);
                piece.style.position = 'fixed';
                piece.style.zIndex = '1000';
                piece.style.margin = '0';
                piece.style.width = originalWidth + 'px';
                piece.style.height = originalHeight + 'px';
                piece.style.left = (e.clientX - shiftX) + 'px';
                piece.style.top = (e.clientY - shiftY) + 'px';
                
                piece.classList.add('dragging');
                piece.classList.remove('placed', 'snap-back');
                
                haptic(HAPTIC.pickup);
                
                // Store drag state
                state.dragState = {
                    piece: piece,
                    pieceState: pieceState,
                    shiftX: shiftX,
                    shiftY: shiftY,
                    originalParent: originalParent,
                    sourceSlot: sourceSlot,
                    currentHoverSlot: null,
                    originalWidth: originalWidth,
                    originalHeight: originalHeight
                };
                
                // Attach listeners to DOCUMENT, not piece
                document.addEventListener('pointermove', onPointerMove);
                document.addEventListener('pointerup', onPointerUp);
                document.addEventListener('pointercancel', onPointerCancel);
            });
            
            // Prevent native drag
            piece.ondragstart = () => false;
        });
    }

    // Document-level move handler
    function onPointerMove(e) {
        if (!state.dragState) return;
        
        const drag = state.dragState;
        
        // Update position
        drag.piece.style.left = (e.clientX - drag.shiftX) + 'px';
        drag.piece.style.top = (e.clientY - drag.shiftY) + 'px';
        
        // Check for slot hover (highlight)
        checkSlotHover(e);
    }

    // Document-level up handler
    function onPointerUp(e) {
        if (!state.dragState) return;
        
        const drag = state.dragState;
        drag.piece.classList.remove('dragging');
        
        // Find drop target
        const dropTarget = findDropTarget(e);
        
        if (dropTarget) {
            dropPiece(dropTarget);
        } else {
            snapBack();
        }
        
        // Cleanup
        cleanupDrag();
    }

    // Document-level cancel handler
    function onPointerCancel() {
        if (!state.dragState) return;
        
        state.dragState.piece.classList.remove('dragging');
        snapBack();
        cleanupDrag();
    }

    // Cleanup helper
    function cleanupDrag() {
        document.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerup', onPointerUp);
        document.removeEventListener('pointercancel', onPointerCancel);
        clearSlotHovers();
        state.dragState = null;
    }
    
    function checkSlotHover(e) {
        const drag = state.dragState;
        if (!drag) return;
        
        const pieceRect = drag.piece.getBoundingClientRect();
        let foundSlot = null;
        
        state.slots.forEach((slotState) => {
            const slotRect = slotState.el.getBoundingClientRect();
            if (rectsOverlap(pieceRect, slotRect, 0.25)) {
                foundSlot = slotState;
            }
        });
        
        // Update hover states
        if (drag.currentHoverSlot !== foundSlot) {
            if (drag.currentHoverSlot) {
                drag.currentHoverSlot.el.classList.remove('hover-active');
            }
            if (foundSlot) {
                foundSlot.el.classList.add('hover-active');
            }
            drag.currentHoverSlot = foundSlot;
        }
    }
    
    function findDropTarget(e) {
        const drag = state.dragState;
        if (!drag) return null;
        
        const pieceRect = drag.piece.getBoundingClientRect();
        
        for (const slotState of state.slots) {
            const slotRect = slotState.el.getBoundingClientRect();
            if (rectsOverlap(pieceRect, slotRect, 0.4)) {
                return slotState;
            }
        }
        
        return null;
    }
    
    function dropPiece(slotState) {
        const drag = state.dragState;
        if (!drag) return;
        
        const piece = drag.piece;
        const pieceState = drag.pieceState;
        const sourceSlot = drag.sourceSlot;
        
        // Check if target slot is already occupied (swap scenario)
        if (slotState.filled && slotState.pieceId !== pieceState.id) {
            const existingPieceState = state.pieces.find(p => p.id === slotState.pieceId);
            
            if (existingPieceState) {
                const existingPiece = existingPieceState.el;
                existingPiece.classList.remove('placed');
                
                existingPiece.style.position = '';
                existingPiece.style.left = '';
                existingPiece.style.top = '';
                existingPiece.style.zIndex = '';
                existingPiece.style.margin = '';
                
                if (sourceSlot) {
                    // Swap to source slot - clear dimensions for CSS
                    existingPiece.style.width = '';
                    existingPiece.style.height = '';
                    sourceSlot.el.appendChild(existingPiece);
                    existingPiece.classList.add('placed');
                    sourceSlot.filled = true;
                    sourceSlot.pieceId = existingPieceState.id;
                    existingPieceState.placed = true;
                    existingPieceState.slotIndex = parseInt(sourceSlot.el.dataset.index);
                    sourceSlot.el.classList.remove('correct', 'incorrect');
                } else {
                    // Return to bank - restore bank size
                    if (existingPieceState.isGrid) {
                        existingPiece.style.width = existingPieceState.bankSize + 'px';
                        existingPiece.style.height = existingPieceState.bankSize + 'px';
                    } else {
                        existingPiece.style.width = '';
                        existingPiece.style.height = '';
                    }
                    bankPieces.appendChild(existingPiece);
                    existingPieceState.placed = false;
                    existingPieceState.slotIndex = null;
                }
            }
        }
        
        // Clear source slot if piece came from one
        if (sourceSlot && sourceSlot !== slotState) {
            if (!sourceSlot.filled || sourceSlot.pieceId === pieceState.id) {
                sourceSlot.el.classList.remove('filled', 'correct', 'incorrect');
                sourceSlot.filled = false;
                sourceSlot.pieceId = null;
                if (sourceSlot.el.dataset.hint) {
                    sourceSlot.el.innerHTML = `<span class="pd-slot-hint">${sourceSlot.el.dataset.hint}</span>`;
                }
            }
        }
        
        // Reset piece styles
        piece.style.position = '';
        piece.style.left = '';
        piece.style.top = '';
        piece.style.zIndex = '';
        piece.style.margin = '';
        
        // Clear dimensions - CSS will fill the slot
        piece.style.width = '';
        piece.style.height = '';
        
        // Clear slot content before adding piece
        slotState.el.innerHTML = '';
        
        // Move piece into slot
        slotState.el.appendChild(piece);
        piece.classList.add('placed');
        slotState.el.classList.add('filled');
        
        // Update state
        slotState.filled = true;
        slotState.pieceId = pieceState.id;
        pieceState.placed = true;
        pieceState.slotIndex = parseInt(slotState.el.dataset.index);
        
        slotState.el.classList.remove('correct', 'incorrect');
        
        haptic(HAPTIC.drop);
        
        // Check if all slots filled - auto-validate
        checkAllSlotsFilled();
    }
    
    function snapBack() {
        const drag = state.dragState;
        if (!drag) return;
        
        const piece = drag.piece;
        const pieceState = drag.pieceState;
        const sourceSlot = drag.sourceSlot;
        
        piece.classList.add('snap-back');
        
        piece.style.position = '';
        piece.style.left = '';
        piece.style.top = '';
        piece.style.zIndex = '';
        piece.style.margin = '';
        
        if (sourceSlot) {
            // Going back to slot - clear dimensions so CSS fills
            piece.style.width = '';
            piece.style.height = '';
            sourceSlot.el.appendChild(piece);
            piece.classList.add('placed');
        } else {
            // Going back to bank
            if (pieceState.isGrid) {
                piece.style.width = pieceState.bankSize + 'px';
                piece.style.height = pieceState.bankSize + 'px';
            } else {
                piece.style.width = '';
                piece.style.height = '';
            }
            bankPieces.appendChild(piece);
            pieceState.placed = false;
            pieceState.slotIndex = null;
        }
    }
    
    function clearSlotHovers() {
        state.slots.forEach((slotState) => {
            slotState.el.classList.remove('hover-active');
        });
    }

    // ===========================================
    // AUTO-VALIDATION
    // ===========================================
    
    function checkAllSlotsFilled() {
        if (state.validating) return;
        
        const allFilled = state.slots.every(s => s.filled);
        
        if (allFilled) {
            state.validating = true;
            setTimeout(() => validateAnswers(), 400);
        }
    }

    function validateAnswers() {
        state.active = false;
        
        let correctCount = 0;
        const passThreshold = state.currentPuzzle.pass_threshold || state.slots.length;
        
        state.slots.forEach((slotState) => {
            const isCorrect = slotState.accepts === slotState.pieceId;
            if (isCorrect) {
                slotState.el.classList.add('correct');
                correctCount++;
            } else {
                slotState.el.classList.add('incorrect');
            }
        });
        
        if (correctCount >= passThreshold) {
            haptic(HAPTIC.correct);
            
            // For grid puzzles, reveal the seamless image
            if (state.currentPuzzle.format === 'grid') {
                setTimeout(() => {
                    dropZone.classList.add('completed');
                }, 300);
            }
            
            setTimeout(() => {
                puzzleSuccess();
            }, 800);
        } else {
            setTimeout(() => {
                state.active = true;
                state.validating = false;
                
                state.slots.forEach((slotState) => {
                    if (slotState.accepts !== slotState.pieceId) {
                        resetSlot(slotState);
                    }
                });
            }, 1200);
        }
    }
    
    function resetSlot(slotState) {
        if (!slotState.filled) return;
        
        const pieceState = state.pieces.find(p => p.id === slotState.pieceId);
        if (pieceState) {
            const piece = pieceState.el;
            piece.classList.remove('placed');
            
            // Restore bank size for grid pieces
            if (pieceState.isGrid) {
                piece.style.width = pieceState.bankSize + 'px';
                piece.style.height = pieceState.bankSize + 'px';
            } else {
                piece.style.width = '';
                piece.style.height = '';
            }
            
            bankPieces.appendChild(piece);
            pieceState.placed = false;
            pieceState.slotIndex = null;
        }
        
        slotState.el.classList.remove('filled', 'correct', 'incorrect');
        if (slotState.el.dataset.hint) {
            slotState.el.innerHTML = `<span class="pd-slot-hint">${slotState.el.dataset.hint}</span>`;
        } else {
            slotState.el.innerHTML = '';
        }
        slotState.filled = false;
        slotState.pieceId = null;
    }
    
    function puzzleSuccess() {
        state.puzzlesCompleted++;
        
        const currentDot = document.querySelector(`.pd-dot[data-index="${state.puzzleIndex}"]`);
        if (currentDot) {
            currentDot.classList.remove('current');
            currentDot.classList.add('complete');
        }
        
        showSuccessEffect();
        
        haptic(HAPTIC.complete);
        
        if (state.puzzleIndex >= state.totalPuzzles - 1) {
            setTimeout(() => {
                showResults(true);
            }, 1000);
        } else {
            setTimeout(() => {
                $('pdNextBtn').classList.remove('pd-hidden');
            }, 800);
        }
    }
    
    function showSuccessEffect() {
        const effect = document.createElement('div');
        effect.className = 'pd-success-effect';
        effect.innerHTML = '<div class="burst"></div><div class="check">✓</div>';
        document.body.appendChild(effect);
        
        setTimeout(() => effect.remove(), 700);
    }
    
    function nextPuzzle() {
        $('pdNextBtn').classList.add('pd-hidden');
        state.puzzleIndex++;
        state.active = true;
        state.validating = false;
        loadPuzzle();
    }

    // ===========================================
    // RESULTS
    // ===========================================
    
    function showResults(won) {
        state.active = false;
        
        $('pdPuzzleArea').classList.add('pd-hidden');
        $('pdHud').classList.add('pd-hidden');
        $('pdNextBtn').classList.add('pd-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('pdTitle').classList.remove('pd-hidden');
        
        const results = $('pdResults');
        results.classList.remove('pd-hidden');
        
        $('pdScore').textContent = `${state.puzzlesCompleted}/${state.totalPuzzles} Puzzles`;
        
        if (won) {
            results.className = 'pd-results success';
            $('pdResultIcon').textContent = '🧩';
            $('pdMessage').textContent = config.meta.success_message;
            markComplete();
        } else {
            results.className = 'pd-results warning';
            $('pdResultIcon').textContent = '😅';
            $('pdMessage').textContent = config.meta.failure_message;
            $('pdRetryBtn').classList.remove('pd-hidden');
        }
    }
    
    function retry() {
        $('pdResults').classList.add('pd-hidden');
        $('pdRetryBtn').classList.add('pd-hidden');
        
        // Show title and subtitle on start screen
        $('pdTitle').classList.remove('pd-hidden');
        $('pdSubtitle').classList.remove('pd-hidden');
        
        $('pdInstructions').classList.remove('pd-hidden');
        $('pdStartBtn').classList.remove('pd-hidden');
    }

    // ===========================================
    // AJAX COMPLETION
    // ===========================================
    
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
                    game_type: 'puzzle_drop',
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
    $('pdStartBtn').addEventListener('click', start);
    $('pdNextBtn').addEventListener('click', nextPuzzle);
    $('pdRetryBtn').addEventListener('click', retry);
})();
</script>