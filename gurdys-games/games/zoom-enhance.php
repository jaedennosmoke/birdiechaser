<?php
/**
 * Zoom & Enhance Game Template
 * 
 * Macro-guessing game where players identify products from zoomed-in detail shots.
 * Uses CSS-based viewport zooming (object-position + scale) for zero server processing.
 * Correct answers trigger a satisfying zoom-out reveal animation.
 * 
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * Mobile Optimizations:
 * - touch-action: manipulation on answer buttons
 * - Minimum 48px touch targets
 * - GPU-accelerated transforms for smooth zoom animations
 * - Haptic feedback on correct answers
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Zoom & Enhance",
 *     "short_description": "Can you identify these products from a tiny detail?",
 *     "instructions": "Look at the zoomed-in image and guess which product it belongs to. You have 10 seconds per round!",
 *     "entry_criteria": "Score 4 out of 5 to enter the pot.",
 *     "success_message": "Sharp eye! You've entered the Gurdy's Games Pot!",
 *     "failure_message": "You scored {score}/{total}. Need {passing} to pass."
 *   },
 *   "settings": {
 *     "time_per_round": 10,
 *     "passing_score": 4,
 *     "total_rounds": 5
 *   },
 *   "rounds": [
 *     {
 *       "image": "https://example.com/product-full.jpg",
 *       "zoom": { "x": 25, "y": 40, "scale": 4 },
 *       "question": "What product is this?",
 *       "options": ["TaylorMade Stealth", "Callaway Paradym", "Titleist TSR"],
 *       "correct": 0
 *     }
 *   ]
 * }
 * 
 * Zoom Coordinate System:
 * - x, y: Center point of zoom as percentage (0-100)
 * - scale: Zoom multiplier (2 = 2x zoom, 4 = 4x zoom, etc.)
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
    isset( $game_data['rounds'] ) &&
    is_array( $game_data['rounds'] ) &&
    count( $game_data['rounds'] ) > 0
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
$rounds   = $game_data['rounds'];

$time_per_round = isset( $settings['time_per_round'] ) ? (int) $settings['time_per_round'] : 10;
$passing_score  = isset( $settings['passing_score'] ) ? (int) $settings['passing_score'] : 4;
$total_rounds   = count( $rounds );

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

// Build config for JavaScript
$js_config = array(
    'meta'     => $meta,
    'settings' => array(
        'time_per_round' => $time_per_round,
        'passing_score'  => $passing_score,
        'total_rounds'   => $total_rounds,
    ),
    'rounds'   => $rounds,
);
?>

<style>
    /* ===========================================
       ZOOM & ENHANCE - GAME STYLES
       Scoped with .ze- prefix
       =========================================== */
    
    .ze-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .ze-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .ze-hidden { display: none !important; }

    /* Instructions Panel */
    .ze-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .ze-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .ze-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .ze-instructions .entry-criteria {
        font-weight: var(--font-weight-semibold);
        color: var(--color-brown-dark);
        margin: 0;
        padding-top: 6px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    /* ===========================================
       HUD BAR - Timer + Progress
       =========================================== */
    .ze-hud {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: var(--color-brown-dark);
        padding: 10px 14px;
        border-radius: var(--radius-standard);
        margin-bottom: 16px;
    }

    .ze-timer {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: 1.1rem;
        color: var(--color-cream-light);
        min-width: 45px;
        text-align: center;
    }

    .ze-timer.warning {
        color: var(--color-yellow-bright);
        animation: zePulse 0.5s ease-in-out infinite;
    }

    @keyframes zePulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }

    .ze-round-info {
        font-family: var(--font-body);
        font-size: 0.9rem;
        color: var(--color-cream-light);
        font-weight: var(--font-weight-medium);
    }

    .ze-progress-dots {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    .ze-dot {
        width: 12px;
        height: 12px;
        min-width: 12px;
        min-height: 12px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transition: background 0.3s ease, box-shadow 0.3s ease;
        flex-shrink: 0;
    }

    .ze-dot.correct {
        background: #22c55e;
        box-shadow: 0 0 6px rgba(34, 197, 94, 0.6);
    }

    .ze-dot.incorrect {
        background: #ef4444;
        box-shadow: 0 0 6px rgba(239, 68, 68, 0.6);
    }

    .ze-dot.current {
        background: var(--color-yellow-bright);
    }

    /* ===========================================
       IMAGE VIEWPORT
       =========================================== */
    .ze-image-container {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        max-width: 280px;
        margin: 0 auto 16px;
        border-radius: var(--radius-standard);
        overflow: hidden;
        border: var(--stroke-medium) solid var(--color-brown-dark);
        background: #fff;
    }

    .ze-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        /* Initial zoomed state - will be set via JS */
        transform-origin: center center;
        transition: transform 0.8s cubic-bezier(0.34, 1.56, 0.64, 1),
                    object-position 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .ze-image.revealing {
        /* Animate to full view */
        transform: scale(1) !important;
        object-position: center center !important;
    }

    /* Zoom indicator overlay */
    .ze-zoom-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        font-size: 0.75rem;
        font-weight: var(--font-weight-bold);
        padding: 4px 8px;
        border-radius: 4px;
        pointer-events: none;
        transition: opacity 0.3s ease;
    }

    .ze-zoom-badge.hidden {
        opacity: 0;
    }

    /* Question text */
    .ze-question {
        font-family: var(--font-heading);
        font-size: clamp(1rem, 3vw, 1.15rem);
        color: var(--color-brown-dark);
        text-align: center;
        margin: 0 0 16px 0;
        font-weight: var(--font-weight-semibold);
    }

    /* ===========================================
       ANSWER BUTTONS - 3 COLUMNS IN ONE ROW
       =========================================== */
    .ze-answers {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 20px;
        max-width: 750px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Stack on mobile */
    @media (max-width: 639px) {
        .ze-answers {
            grid-template-columns: 1fr;
            max-width: 100%;
        }
    }

    .ze-answer-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-semibold);
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        color: var(--color-brown-dark);
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 16px 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        min-height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (hover: hover) {
        .ze-answer-btn:hover:not(:disabled) {
            background: var(--color-brown-dark);
            color: var(--color-cream-light);
        }
    }

    .ze-answer-btn:active:not(:disabled) {
        transform: scale(0.98);
    }

    .ze-answer-btn:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }

    .ze-answer-btn.correct {
        background: #22c55e;
        border-color: #16a34a;
        color: white;
        opacity: 1 !important;
        animation: zeCorrectPop 0.4s ease;
    }

    @keyframes zeCorrectPop {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }

    .ze-answer-btn.incorrect {
        background: #ef4444;
        border-color: #dc2626;
        color: white;
        opacity: 1 !important;
        animation: zeShake 0.5s ease;
    }

    @keyframes zeShake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-8px); }
        40% { transform: translateX(8px); }
        60% { transform: translateX(-6px); }
        80% { transform: translateX(6px); }
    }

    /* Dim non-selected buttons */
    .ze-answer-btn:disabled:not(.correct):not(.incorrect) {
        opacity: 0.35;
    }

    /* ===========================================
       FEEDBACK OVERLAY
       =========================================== */
    .ze-feedback {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-family: var(--font-heading);
        font-size: 1.5rem;
        font-weight: var(--font-weight-bold);
        padding: 12px 24px;
        border-radius: var(--radius-standard);
        pointer-events: none;
        opacity: 0;
        z-index: 10;
    }

    .ze-feedback.correct {
        background: rgba(34, 197, 94, 0.95);
        color: white;
        animation: zeFeedbackIn 0.4s ease forwards;
    }

    .ze-feedback.incorrect {
        background: rgba(239, 68, 68, 0.95);
        color: white;
        animation: zeFeedbackIn 0.4s ease forwards;
    }

    .ze-feedback.timeout {
        background: rgba(234, 179, 8, 0.95);
        color: var(--color-brown-dark);
        animation: zeFeedbackIn 0.4s ease forwards;
    }

    @keyframes zeFeedbackIn {
        0% { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
        100% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
    }

    /* ===========================================
       RESULTS PANEL
       =========================================== */
    .ze-results {
        padding: 28px 20px;
        background: #f2daa0;
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .ze-results.success {
        background: #f2daa0;
    }

    .ze-results.warning {
        background: #f2daa0;
    }

    .ze-result-icon {
        font-size: 3rem;
        margin-bottom: 10px;
    }

    .ze-score {
        font-family: var(--font-heading);
        font-size: clamp(1.3rem, 4vw, 1.6rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin-bottom: 8px;
    }

    .ze-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        color: var(--color-brown-dark);
        line-height: 1.5;
    }

    /* ===========================================
       CONTROLS
       =========================================== */
    .ze-controls {
        text-align: center;
    }

    .ze-btn {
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
        transition: opacity 0.2s ease;
        touch-action: manipulation;
    }

    @media (hover: hover) {
        .ze-btn:hover {
            opacity: 0.9;
        }
    }

    .ze-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .ze-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    /* ===========================================
       REDUCED MOTION
       =========================================== */
    @media (prefers-reduced-motion: reduce) {
        .ze-image,
        .ze-timer.warning,
        .ze-dot.current,
        .ze-answer-btn.correct,
        .ze-answer-btn.incorrect,
        .ze-feedback {
            animation: none;
            transition: none;
        }
    }

    /* ===========================================
       TABLET+
       =========================================== */
    @media (min-width: 640px) {
        .ze-title { font-size: 1.4rem; }
        .ze-hud { padding: 12px 18px; }
        .ze-dot { width: 14px; height: 14px; }
        .ze-image-container { max-width: 320px; }
        .ze-answers { 
            gap: 15px;
        }
        .ze-answer-btn {
            padding: 18px 16px;
            min-height: 70px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="ze-title" id="zeTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="ze-subtitle" id="zeSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="ze-instructions" id="zeInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- HUD Bar (hidden until game starts) -->
<div class="ze-hud ze-hidden" id="zeHud">
    <div class="ze-timer" id="zeTimer"><?php echo esc_html( $time_per_round ); ?>s</div>
    <div class="ze-round-info">Round <span id="zeCurrentRound">1</span>/<?php echo esc_html( $total_rounds ); ?></div>
    <div class="ze-progress-dots" id="zeProgressDots">
        <?php for ( $i = 0; $i < $total_rounds; $i++ ) : ?>
            <div class="ze-dot" data-index="<?php echo $i; ?>"></div>
        <?php endfor; ?>
    </div>
</div>

<!-- Game Area (hidden until game starts) -->
<div id="zeGameArea" class="ze-hidden">
    <div class="ze-image-container" id="zeImageContainer">
        <img class="ze-image" id="zeImage" src="" alt="Zoomed product detail" draggable="false">
        <div class="ze-zoom-badge" id="zeZoomBadge">🔍 4x</div>
        <div class="ze-feedback" id="zeFeedback"></div>
    </div>
    
    <p class="ze-question" id="zeQuestion"></p>
    
    <div class="ze-answers" id="zeAnswers">
        <!-- Buttons generated by JS -->
    </div>
</div>

<!-- Results (hidden until game ends) -->
<div id="zeResults" class="ze-results ze-hidden">
    <div class="ze-result-icon" id="zeResultIcon"></div>
    <div class="ze-score" id="zeScore"></div>
    <div class="ze-message" id="zeMessage"></div>
</div>

<!-- Controls -->
<div class="ze-controls">
    <button class="ze-btn" id="zeStartBtn">Start Game</button>
    <button class="ze-btn secondary ze-hidden" id="zeRetryBtn">Try Again</button>
</div>

<script>
(function() {
    'use strict';
    
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    
    // Game configuration from PHP
    const config = <?php echo wp_json_encode( $js_config ); ?>;
    
    // ===========================================
    // UTILITY FUNCTIONS
    // ===========================================
    
    const $ = id => document.getElementById(id);
    
    /**
     * Haptic feedback helper
     */
    const HAPTIC = { light: 10, correct: 50, wrong: [30, 50, 30] };
    function haptic(pattern) {
        if (!navigator.vibrate) return;
        navigator.vibrate(pattern);
    }
    
    /**
     * Shuffle array (Fisher-Yates)
     */
    function shuffle(arr) {
        const a = [...arr];
        for (let i = a.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [a[i], a[j]] = [a[j], a[i]];
        }
        return a;
    }
    
    // ===========================================
    // GAME STATE
    // ===========================================
    
    const state = {
        active: false,
        rounds: [],
        currentRound: 0,
        score: 0,
        timeLeft: 0,
        timer: null,
        answered: false
    };
    
    // ===========================================
    // GAME FLOW
    // ===========================================
    
    function start() {
        // Shuffle rounds for variety on replay
        state.rounds = shuffle(config.rounds);
        state.currentRound = 0;
        state.score = 0;
        state.active = true;
        
        // Reset progress dots
        document.querySelectorAll('.ze-dot').forEach(dot => {
            dot.classList.remove('correct', 'incorrect', 'current');
        });
        
        // Hide title during gameplay to save space
        $('zeTitle').classList.add('ze-hidden');
        $('zeSubtitle').classList.add('ze-hidden');
        
        // Hide instructions, show game
        $('zeInstructions').classList.add('ze-hidden');
        $('zeStartBtn').classList.add('ze-hidden');
        $('zeRetryBtn').classList.add('ze-hidden');
        $('zeResults').classList.add('ze-hidden');
        $('zeHud').classList.remove('ze-hidden');
        $('zeGameArea').classList.remove('ze-hidden');
        
        loadRound();
    }
    
    function loadRound() {
        const round = state.rounds[state.currentRound];
        state.answered = false;
        
        // Update round counter
        $('zeCurrentRound').textContent = state.currentRound + 1;
        
        // Mark current dot
        document.querySelectorAll('.ze-dot').forEach((dot, i) => {
            dot.classList.toggle('current', i === state.currentRound);
        });
        
        // Set up image with zoom
        const img = $('zeImage');
        const zoom = round.zoom;
        
        // Reset reveal state
        img.classList.remove('revealing');
        
        // Apply zoom: scale up and position to show detail area
        img.style.transform = `scale(${zoom.scale})`;
        img.style.objectPosition = `${zoom.x}% ${zoom.y}%`;
        img.src = round.image;
        
        // Update zoom badge
        $('zeZoomBadge').textContent = `🔍 ${zoom.scale}x`;
        $('zeZoomBadge').classList.remove('hidden');
        
        // Clear feedback
        $('zeFeedback').className = 'ze-feedback';
        $('zeFeedback').textContent = '';
        
        // Set question
        $('zeQuestion').textContent = round.question || 'What product is this?';
        
        // Render answer buttons
        renderAnswers(round);
        
        // Start timer
        startTimer();
    }
    
    function renderAnswers(round) {
        const container = $('zeAnswers');
        container.innerHTML = '';
        
        round.options.forEach((option, i) => {
            const btn = document.createElement('button');
            btn.className = 'ze-answer-btn';
            btn.textContent = option;
            btn.onclick = () => handleAnswer(i);
            container.appendChild(btn);
        });
    }
    
    function startTimer() {
        state.timeLeft = config.settings.time_per_round;
        updateTimerDisplay();
        
        state.timer = setInterval(() => {
            state.timeLeft--;
            updateTimerDisplay();
            
            if (state.timeLeft <= 0) {
                clearInterval(state.timer);
                handleTimeout();
            }
        }, 1000);
    }
    
    function updateTimerDisplay() {
        const el = $('zeTimer');
        el.textContent = state.timeLeft + 's';
        el.classList.toggle('warning', state.timeLeft <= 3);
    }
    
    function handleAnswer(selectedIndex) {
        if (!state.active || state.answered) return;
        state.answered = true;
        
        clearInterval(state.timer);
        
        const round = state.rounds[state.currentRound];
        const isCorrect = selectedIndex === round.correct;
        const btns = document.querySelectorAll('.ze-answer-btn');
        
        // Disable all buttons
        btns.forEach(btn => btn.disabled = true);
        
        // Mark selected button
        btns[selectedIndex].classList.add(isCorrect ? 'correct' : 'incorrect');
        
        // Update dot
        const dot = document.querySelector(`.ze-dot[data-index="${state.currentRound}"]`);
        dot.classList.remove('current');
        dot.classList.add(isCorrect ? 'correct' : 'incorrect');
        
        // Show feedback
        showFeedback(isCorrect ? 'correct' : 'incorrect', isCorrect ? '✓ Correct!' : 'Not quite!');
        
        // Haptic
        haptic(isCorrect ? HAPTIC.correct : HAPTIC.wrong);
        
        if (isCorrect) {
            state.score++;
            
            // Trigger reveal animation
            $('zeImage').classList.add('revealing');
            $('zeZoomBadge').classList.add('hidden');
            
            // Also highlight correct answer if they chose wrong
        } else {
            // Don't reveal on wrong - keep mystery for retry
        }
        
        // Advance after delay
        setTimeout(() => {
            if (isCorrect) {
                // Longer delay to appreciate the reveal
                setTimeout(nextRound, 800);
            } else {
                nextRound();
            }
        }, isCorrect ? 1200 : 1000);
    }
    
    function handleTimeout() {
        if (state.answered) return;
        state.answered = true;
        
        const btns = document.querySelectorAll('.ze-answer-btn');
        btns.forEach(btn => btn.disabled = true);
        
        // Mark dot as incorrect (timeout = wrong)
        const dot = document.querySelector(`.ze-dot[data-index="${state.currentRound}"]`);
        dot.classList.remove('current');
        dot.classList.add('incorrect');
        
        showFeedback('timeout', "⏱️ Time's up!");
        haptic(HAPTIC.wrong);
        
        setTimeout(nextRound, 1200);
    }
    
    function showFeedback(type, text) {
        const el = $('zeFeedback');
        el.textContent = text;
        el.className = 'ze-feedback ' + type;
    }
    
    function nextRound() {
        state.currentRound++;
        
        if (state.currentRound >= state.rounds.length) {
            endGame();
        } else {
            loadRound();
        }
    }
    
    function endGame() {
        state.active = false;
        
        $('zeHud').classList.add('ze-hidden');
        $('zeGameArea').classList.add('ze-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('zeTitle').classList.remove('ze-hidden');
        
        const passed = state.score >= config.settings.passing_score;
        const results = $('zeResults');
        
        results.classList.remove('ze-hidden', 'success', 'warning');
        results.classList.add(passed ? 'success' : 'warning');
        
        $('zeResultIcon').textContent = passed ? '🔍' : '👀';
        $('zeScore').textContent = `${state.score} / ${config.settings.total_rounds}`;
        
        // Format message with placeholders
        let message = passed ? config.meta.success_message : config.meta.failure_message;
        message = message
            .replace('{score}', state.score)
            .replace('{total}', config.settings.total_rounds)
            .replace('{passing}', config.settings.passing_score);
        $('zeMessage').textContent = message;
        
        if (passed) {
            markComplete();
        } else {
            $('zeRetryBtn').classList.remove('ze-hidden');
        }
    }
    
    function retry() {
        $('zeResults').classList.add('ze-hidden');
        $('zeRetryBtn').classList.add('ze-hidden');
        
        // Show title and subtitle on start screen
        $('zeTitle').classList.remove('ze-hidden');
        $('zeSubtitle').classList.remove('ze-hidden');
        
        $('zeInstructions').classList.remove('ze-hidden');
        $('zeStartBtn').classList.remove('ze-hidden');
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
                    game_type: 'zoom_enhance',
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
    
    $('zeStartBtn').addEventListener('click', start);
    $('zeRetryBtn').addEventListener('click', retry);
    
    // Prevent image dragging
    $('zeImage').addEventListener('dragstart', e => e.preventDefault());
})();
</script>